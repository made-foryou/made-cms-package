<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Closure;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/**
 * Asks addresses on the web whether they answer, a few at a time, as a visitor's browser would open them: the headers
 * first, and the address itself when a server does not answer those alone, without reading what it sends. It follows
 * up to MAX_REDIRECTS redirects over http and https, says who asks (AGENT, with the site), and never asks an address
 * on this machine or a private network, also not at the end of a redirect, unless it is the site itself: a link an
 * editor types would otherwise let the server look around its own network. A name that only resolves to such an
 * address is not caught; that would take a lookup of its own.
 */
final class HttpProbe
{
    public const string AGENT = 'MadeCmsLinkBot';

    public const int MAX_REDIRECTS = 10;

    /**
     * The message of a redirect refused because it leads to this machine or a private network.
     */
    public const string REFUSED = 'Made CMS does not follow a link to this machine or a private network.';

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $urls  http(s) addresses
     * @return array<TKey, HttpAnswer> in the order of the addresses
     */
    public static function probe(array $urls, int $timeout, int $concurrency): array
    {
        $answers = [];
        $open = [];

        foreach ($urls as $key => $url) {
            if (self::blocks($url)) {
                $answers[$key] = new HttpAnswer(failure: HttpAnswer::BLOCKED);
            } else {
                $open[$key] = $url;
            }
        }

        // Laravel 12.0 has no limit of its own in a pool, so the addresses go in parts of the limit.
        foreach (array_chunk($open, max(1, $concurrency), true) as $part) {
            $again = [];

            foreach (self::send('HEAD', $part, $timeout) as $key => $answer) {
                if ($answer->status !== null && ($answer->status < 200 || $answer->status >= 300)) {
                    $again[$key] = $part[$key];
                } else {
                    $answers[$key] = $answer;
                }
            }

            foreach (self::send('GET', $again, $timeout) as $key => $answer) {
                $answers[$key] = $answer;
            }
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
     * Whether an address is on this machine or a private network (and not on the site itself), or has no host.
     */
    public static function blocks(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return true;
        }

        $host = strtolower(trim($host, '[]'));

        if (preg_replace('/^www\./', '', $host) === strtolower(Site::host())) {
            return false;
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP) !== false && IpUtils::isPrivateIp($host);
    }

    /**
     * The `on_headers` of a GET: it stops the answer once its status is known, so a large page or file is never read.
     * A redirect goes on, so its end is reached.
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
     * The `on_redirect` of every request: a redirect to this machine or a private network ends it as a failed
     * connection.
     */
    public static function refuseBlockedRedirects(): Closure
    {
        return static function (RequestInterface $request, ResponseInterface $response, UriInterface $uri): void {
            if (self::blocks((string) $uri)) {
                throw new ConnectException(self::REFUSED, $request);
            }
        };
    }

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $urls
     * @return array<TKey, HttpAnswer>
     */
    private static function send(string $method, array $urls, int $timeout): array
    {
        if ($urls === []) {
            return [];
        }

        $keys = array_keys($urls);

        $results = Http::pool(function (Pool $pool) use ($method, $urls, $timeout): void {
            foreach (array_values($urls) as $index => $url) {
                $request = $pool->as((string) $index)
                    ->withUserAgent(self::userAgent())
                    ->timeout($timeout)
                    ->connectTimeout($timeout)
                    ->withOptions([
                        'allow_redirects' => [
                            'max' => self::MAX_REDIRECTS,
                            'protocols' => ['http', 'https'],
                            'on_redirect' => self::refuseBlockedRedirects(),
                        ],
                        ...($method === 'GET' ? ['on_headers' => self::stopAfterHeaders()] : []),
                    ]);

                $method === 'GET' ? $request->get($url) : $request->head($url);
            }
        });

        $answers = [];

        foreach ($keys as $index => $key) {
            $answers[$key] = self::answer($results[(string) $index] ?? null);
        }

        return $answers;
    }

    private static function answer(mixed $result): HttpAnswer
    {
        if (! $result instanceof Response) {
            return new HttpAnswer(failure: $result instanceof Throwable ? self::failure($result->getMessage()) : HttpAnswer::CONNECTION);
        }

        $status = $result->status();
        $seconds = $result->transferStats?->getTransferTime();

        return new HttpAnswer(
            status: $status,
            failure: $status >= 300 && $status < 400 ? HttpAnswer::REDIRECTS : null,
            milliseconds: is_float($seconds) ? (int) round($seconds * 1000) : null,
        );
    }

    /**
     * Why no answer came, from the number cURL gives its error.
     */
    private static function failure(string $message): string
    {
        if (str_contains($message, self::REFUSED)) {
            return HttpAnswer::BLOCKED;
        }

        if (preg_match('/cURL error (\d+)/', $message, $match) !== 1) {
            return HttpAnswer::CONNECTION;
        }

        return match ((int) $match[1]) {
            6 => HttpAnswer::DNS,
            28 => HttpAnswer::TIMEOUT,
            47 => HttpAnswer::REDIRECTS,
            35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91 => HttpAnswer::TLS,
            default => HttpAnswer::CONNECTION,
        };
    }
}
