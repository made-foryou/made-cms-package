<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Closure;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Asks addresses on the web whether they answer, a few at a time, as a visitor's browser would open them: the headers
 * first, and the address itself when a server does not answer those alone, without reading what it sends. It says who
 * asks (AGENT, with the site) and follows up to MAX_REDIRECTS redirects over http and https itself, one step at a time.
 *
 * It never asks the server itself or a network behind it, so a link an editor types cannot make the server look around
 * its own network: before every step it looks up the addresses the host stands for (HostAddresses), refuses the step
 * when one of them is not public, and connects to exactly those addresses, so the name cannot point elsewhere by the
 * time curl connects. The site itself is asked as it is, also on a private network: its own host on its own port, or
 * on 80 or 443 when it runs on one of those.
 */
final class HttpProbe
{
    public const string AGENT = 'MadeCmsLinkBot';

    public const int MAX_REDIRECTS = 10;

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $urls  http(s) addresses
     * @return array<TKey, HttpAnswer> in the order of the addresses
     */
    public static function probe(array $urls, int $timeout, int $concurrency): array
    {
        $answers = self::follow('HEAD', $urls, $timeout, $concurrency);

        $again = array_filter(
            $urls,
            fn (int|string $key): bool => $answers[$key]->status !== null && ($answers[$key]->status < 200 || $answers[$key]->status >= 300),
            ARRAY_FILTER_USE_KEY,
        );

        foreach (self::follow('GET', $again, $timeout, $concurrency) as $key => $answer) {
            $answers[$key] = $answer;
        }

        $ordered = [];

        foreach (array_keys($urls) as $key) {
            $ordered[$key] = $answers[$key];
        }

        return $ordered;
    }

    public static function userAgent(): string
    {
        return 'Mozilla/5.0 (compatible; '.self::AGENT.'/1.0; +'.Site::url('/').')';
    }

    /**
     * The `on_headers` of a GET: it stops the answer once its status is known, so a large page or file is never read.
     * A redirect is let through, so its Location is there to follow (follow()).
     */
    public static function stopAfterHeaders(): Closure
    {
        return static function (ResponseInterface $response): void {
            $status = $response->getStatusCode();

            if ($status < 300 || $status >= 400) {
                throw new RuntimeException('Made CMS only reads the status of a link.');
            }
        };
    }

    /**
     * Asks every address with the method and follows its redirects, a round of steps at a time: every step is checked
     * and pinned to the addresses it was checked on before it is asked (connection()).
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $urls
     * @return array<TKey, HttpAnswer>
     */
    private static function follow(string $method, array $urls, int $timeout, int $concurrency): array
    {
        $answers = [];
        $steps = array_map(fn (string $url): array => ['url' => $url, 'redirects' => 0, 'milliseconds' => null], $urls);

        while ($steps !== []) {
            $connections = [];

            foreach ($steps as $key => $step) {
                $connection = self::connection($step['url']);

                if (is_string($connection)) {
                    $answers[$key] = new HttpAnswer(failure: $connection);
                    unset($steps[$key]);
                } else {
                    $connections[$key] = $connection;
                }
            }

            foreach (self::send($method, $steps, $connections, $timeout, $concurrency) as $key => $result) {
                $step = $steps[$key];
                unset($steps[$key]);

                $milliseconds = self::took($result, $step['milliseconds']);
                $next = self::redirect($step['url'], $result);

                if ($next === null || $step['redirects'] >= self::MAX_REDIRECTS) {
                    $answers[$key] = self::answer($result, $milliseconds);
                } elseif (! in_array(strtolower((string) parse_url($next, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                    $answers[$key] = new HttpAnswer(failure: HttpAnswer::CONNECTION);
                } else {
                    $steps[$key] = ['url' => $next, 'redirects' => $step['redirects'] + 1, 'milliseconds' => $milliseconds];
                }
            }
        }

        return $answers;
    }

    /**
     * How to connect to an address: the cURL options that pin its host to the addresses it was checked on, none for
     * the site itself, or why it is not asked (BLOCKED, DNS).
     *
     * @return array<int, list<string>>|string
     */
    private static function connection(string $url): array|string
    {
        $parts = parse_url($url);
        $host = is_array($parts) ? strtolower($parts['host'] ?? '') : '';

        if ($host === '') {
            return HttpAnswer::BLOCKED;
        }

        $port = $parts['port'] ?? self::defaultPort($parts['scheme'] ?? '');

        if (self::isSite($host, $port)) {
            return [];
        }

        $addresses = HostAddresses::of($host);

        if ($addresses === []) {
            return HttpAnswer::DNS;
        }

        foreach ($addresses as $address) {
            if (! HostAddresses::isPublic($address)) {
                return HttpAnswer::BLOCKED;
            }
        }

        $pinned = implode(',', array_map(fn (string $address): string => str_contains($address, ':') ? "[{$address}]" : $address, $addresses));

        // cURL may look a name up with or without its closing dot; both are pinned, so it never asks DNS itself.
        return [CURLOPT_RESOLVE => array_map(
            fn (string $name): string => "{$name}:{$port}:{$pinned}",
            array_values(array_unique([$host, rtrim($host, '.')])),
        )];
    }

    /**
     * Whether an address is on the site itself: its host (also with www.) on its port, or on 80 or 443 when the site
     * runs on one of those, so a link cannot reach another service on the machine of the site by its name.
     */
    private static function isSite(string $host, int $port): bool
    {
        if (preg_replace('/^www\./', '', trim($host, '[]')) !== strtolower(Site::host())) {
            return false;
        }

        $site = parse_url(Site::url('/'));
        $sitePort = is_array($site) ? $site['port'] ?? self::defaultPort($site['scheme'] ?? '') : 0;
        $web = [80, 443];

        return $port === $sitePort || (in_array($port, $web, true) && in_array($sitePort, $web, true));
    }

    private static function defaultPort(string $scheme): int
    {
        return strtolower($scheme) === 'https' ? 443 : 80;
    }

    /**
     * Asks every step at once, as many at a time as the limit, without following a redirect.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, array{url: string, redirects: int, milliseconds: int|null}>  $steps
     * @param  array<TKey, array<int, list<string>>>  $connections
     * @return array<TKey, mixed> the response or the exception of every step
     */
    private static function send(string $method, array $steps, array $connections, int $timeout, int $concurrency): array
    {
        if ($steps === []) {
            return [];
        }

        $keys = array_keys($steps);

        $results = Http::pool(function (Pool $pool) use ($method, $keys, $steps, $connections, $timeout): void {
            foreach ($keys as $index => $key) {
                $request = $pool->as((string) $index)
                    ->withUserAgent(self::userAgent())
                    ->timeout($timeout)
                    ->connectTimeout($timeout)
                    ->withOptions([
                        'allow_redirects' => false,
                        ...($connections[$key] === [] ? [] : ['curl' => $connections[$key]]),
                        ...($method === 'GET' ? ['on_headers' => self::stopAfterHeaders()] : []),
                    ]);

                $method === 'GET' ? $request->get($steps[$key]['url']) : $request->head($steps[$key]['url']);
            }
        }, max(1, $concurrency));

        $sent = [];

        foreach ($keys as $index => $key) {
            $sent[$key] = $results[(string) $index] ?? null;
        }

        return $sent;
    }

    /**
     * Where a redirect leads, from the address it came from: null when the answer is no redirect, an empty address when
     * its Location cannot be read.
     */
    private static function redirect(string $url, mixed $result): ?string
    {
        if (! $result instanceof Response || $result->status() < 300 || $result->status() >= 400) {
            return null;
        }

        $location = $result->header('Location');

        if ($location === '') {
            return null;
        }

        try {
            return (string) UriResolver::resolve(new Uri($url), new Uri($location));
        } catch (InvalidArgumentException) {
            return '';
        }
    }

    /**
     * How long the steps so far took, with this one: a visitor waits for all of them.
     */
    private static function took(mixed $result, ?int $before): ?int
    {
        $seconds = $result instanceof Response ? $result->transferStats?->getTransferTime() : null;

        return is_float($seconds) ? ($before ?? 0) + (int) round($seconds * 1000) : $before;
    }

    private static function answer(mixed $result, ?int $milliseconds): HttpAnswer
    {
        if (! $result instanceof Response) {
            return new HttpAnswer(failure: $result instanceof Throwable ? self::failure($result->getMessage()) : HttpAnswer::CONNECTION);
        }

        $status = $result->status();

        return new HttpAnswer(
            status: $status,
            failure: $status >= 300 && $status < 400 ? HttpAnswer::REDIRECTS : null,
            milliseconds: $milliseconds,
        );
    }

    /**
     * Why no answer came, from the number cURL gives its error.
     */
    private static function failure(string $message): string
    {
        if (preg_match('/cURL error (\d+)/', $message, $match) !== 1) {
            return HttpAnswer::CONNECTION;
        }

        return match ((int) $match[1]) {
            6 => HttpAnswer::DNS,
            28 => HttpAnswer::TIMEOUT,
            35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91 => HttpAnswer::TLS,
            default => HttpAnswer::CONNECTION,
        };
    }
}
