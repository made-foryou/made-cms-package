<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Support\HostAddresses;
use Made\CmsPackage\Support\HttpAnswer;
use Made\CmsPackage\Support\HttpProbe;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
    Http::preventStrayRequests();
});

/**
 * A faked answer of a connection that failed, as Guzzle rejects it with the message of cURL.
 */
function failedProbeConnection(Request $request, string $message): PromiseInterface
{
    return Create::rejectionFor(new ConnectException($message, $request->toPsrRequest()));
}

it('asks only the headers of an address that answers', function (): void {
    Http::fake(['*' => Http::response('', 200)]);

    expect(HttpProbe::probe(['nttb' => 'https://nttb.example/uitslagen'], 10, 5))
        ->toEqual(['nttb' => new HttpAnswer(status: 200)]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'HEAD' && $request->url() === 'https://nttb.example/uitslagen');
});

it('asks the address again when it does not answer the headers alone', function (int $head, int $get): void {
    Http::fake(fn (Request $request) => Http::response('', $request->method() === 'HEAD' ? $head : $get));

    expect(HttpProbe::probe(['https://nttb.example/uitslagen'], 10, 5))->toEqual([new HttpAnswer(status: $get)]);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET');
})->with([
    'a server that refuses HEAD' => [405, 200],
    'a server that answers HEAD wrongly' => [404, 200],
    'an address that is gone' => [404, 404],
    'a server error' => [503, 500],
]);

it('says what failed when no answer came, without asking again', function (string $message, string $failure): void {
    $asked = [];
    Http::fake(function (Request $request) use (&$asked, $message): PromiseInterface {
        $asked[] = $request->method();

        return failedProbeConnection($request, $message);
    });

    expect(HttpProbe::probe(['https://oud-forum.example'], 10, 5))->toEqual([new HttpAnswer(failure: $failure)])
        ->and($asked)->toBe(['HEAD']);
})->with([
    'a domain that does not exist' => ['cURL error 6: Could not resolve host: oud-forum.example', HttpAnswer::DNS],
    'no answer in time' => ['cURL error 28: Operation timed out after 10001 milliseconds', HttpAnswer::TIMEOUT],
    'a refused connection' => ['cURL error 7: Failed to connect to oud-forum.example port 443', HttpAnswer::CONNECTION],
    'a connection that broke off' => ['cURL error 52: Empty reply from server', HttpAnswer::CONNECTION],
    'an invalid certificate' => ['cURL error 60: SSL certificate problem: certificate has expired', HttpAnswer::TLS],
    'a failed handshake' => ['cURL error 35: OpenSSL SSL_connect: Connection reset by peer', HttpAnswer::TLS],
    'a message without cURL' => ['Connection refused', HttpAnswer::CONNECTION],
]);

it('takes a redirect it ends on as too many redirects', function (): void {
    Http::fake(['*' => Http::response('', 301)]);

    expect(HttpProbe::probe(['https://lus.example'], 10, 5))
        ->toEqual([new HttpAnswer(status: 301, failure: HttpAnswer::REDIRECTS)]);
});

it('answers every address under its own key, a few at a time', function (): void {
    Http::fake(fn (Request $request) => Http::response('', str_contains($request->url(), 'weg') ? 404 : 200));

    $answers = HttpProbe::probe([
        'a' => 'https://een.example',
        7 => 'https://twee.example/weg',
        'c' => 'https://drie.example',
        'd' => 'https://vier.example/weg',
        12 => 'https://vijf.example',
    ], 10, 2);

    expect(array_keys($answers))->toBe(['a', 7, 'c', 'd', 12])
        ->and(array_map(fn (HttpAnswer $answer): ?int => $answer->status, $answers))
        ->toBe(['a' => 200, 7 => 404, 'c' => 200, 'd' => 404, 12 => 200]);
});

it('answers nothing for no addresses', function (): void {
    expect(HttpProbe::probe([], 10, 5))->toBe([]);

    Http::assertNothingSent();
});

it('says who asks, with the site', function (): void {
    Http::fake(['*' => Http::response('', 200)]);

    HttpProbe::probe(['https://nttb.example'], 10, 5);

    Http::assertSent(fn (Request $request): bool => $request->header('User-Agent') === [
        'Mozilla/5.0 (compatible; MadeCmsLinkBot/1.0; +https://ttvmerwestad.example/)',
    ]);
    expect(HttpProbe::userAgent())->toContain(HttpProbe::AGENT);
});

it('never asks an address on this machine or a private network', function (string $url): void {
    Http::fake();

    expect(HttpProbe::probe([$url], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::BLOCKED)]);

    Http::assertNothingSent();
})->with([
    'localhost' => ['http://localhost/admin'],
    'a name under localhost' => ['http://api.localhost/'],
    'the loopback address' => ['http://127.0.0.1:6379/'],
    'a private network' => ['http://10.0.0.5/'],
    'a home network' => ['http://192.168.1.1/'],
    'the metadata of a cloud server' => ['http://169.254.169.254/latest/meta-data'],
    'the loopback address of IPv6' => ['http://[::1]/'],
    'no host' => ['https:///pad'],
    'the loopback address as one number' => ['http://2130706433/'],
    'the loopback address shortened' => ['http://127.1:6379/'],
    'the loopback address in hexadecimal' => ['http://0x7f.1/'],
    'the loopback address in octal' => ['http://0177.0.0.1/'],
    'zero' => ['http://0/'],
    'the metadata of a cloud server as one number' => ['http://2852039166/latest/meta-data'],
    'the loopback address mapped in IPv6' => ['http://[::ffff:127.0.0.1]/'],
]);

it('never asks a name that stands for this machine or a private network, also not next to a public address', function (string $url): void {
    HostAddresses::resolveUsing(fn (string $name): array => match ($name) {
        'intern.example' => ['127.0.0.1'],
        'half.example' => ['93.184.216.34', '10.0.0.5'],
        'zes.example' => ['::1'],
        default => ['93.184.216.34'],
    });
    Http::fake();

    expect(HttpProbe::probe([$url], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::BLOCKED)]);

    Http::assertNothingSent();
})->with([
    'a name for the loopback address' => ['http://intern.example/admin'],
    'a name for a public and a private address' => ['https://half.example/'],
    'a name for the loopback address of IPv6' => ['http://zes.example:6379/'],
]);

it('takes a name that stands for no address as a domain that does not exist, without asking it', function (): void {
    HostAddresses::resolveUsing(fn (): array => []);
    Http::fake();

    expect(HttpProbe::probe(['https://oud-forum.example'], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::DNS)]);

    Http::assertNothingSent();
});

it('connects to exactly the addresses it checked, and follows no redirect on its own', function (): void {
    HostAddresses::resolveUsing(fn (): array => ['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946']);
    $sent = [];
    Http::fake(function (Request $request, array $options) use (&$sent) {
        $sent[] = $options;

        return Http::response('', 200);
    });

    HttpProbe::probe(['https://NTTB.example:8443/uitslagen', 'http://nttb.example./'], 10, 5);

    expect($sent[0]['curl'][CURLOPT_RESOLVE])->toBe(['nttb.example:8443:93.184.216.34,[2606:2800:220:1:248:1893:25c8:1946]'])
        ->and($sent[0]['allow_redirects'])->toBeFalse()
        ->and($sent[1]['curl'][CURLOPT_RESOLVE])->toBe([
            'nttb.example.:80:93.184.216.34,[2606:2800:220:1:248:1893:25c8:1946]',
            'nttb.example:80:93.184.216.34,[2606:2800:220:1:248:1893:25c8:1946]',
        ]);
});

it('checks every redirect before it follows it, and never asks a step on this machine or a private network', function (string $location): void {
    HostAddresses::resolveUsing(fn (string $name): array => $name === 'intern.example' ? ['192.168.1.10'] : ['93.184.216.34']);
    Http::fake(fn (Request $request) => Http::response('', 302, ['Location' => $location]));

    expect(HttpProbe::probe(['https://kort.example/x'], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::BLOCKED)]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://kort.example/x');
})->with([
    'the loopback address as one number' => ['http://2130706433/'],
    'the loopback address shortened' => ['http://127.1:6379/'],
    'a name for a private network' => ['http://intern.example/admin'],
    'the loopback address of IPv6' => ['http://[::1]/'],
    'the metadata of a cloud server' => ['http://169.254.169.254/latest'],
]);

it('follows a redirect from the address it came from', function (): void {
    Http::fake(function (Request $request) {
        return match ($request->url()) {
            'https://kort.example/x' => Http::response('', 301, ['Location' => '/nieuw?id=4']),
            'https://kort.example/nieuw?id=4' => Http::response('', 302, ['Location' => 'https://nttb.example/uitslagen']),
            default => Http::response('', 200),
        };
    });

    expect(HttpProbe::probe(['https://kort.example/x'], 10, 5))->toEqual([new HttpAnswer(status: 200)]);

    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://nttb.example/uitslagen' && $request->method() === 'HEAD');
});

it('stops after the most redirects it follows', function (): void {
    $asked = 0;
    Http::fake(function () use (&$asked) {
        $asked++;

        return Http::response('', 301, ['Location' => "/lus-{$asked}"]);
    });

    expect(HttpProbe::probe(['https://lus.example'], 10, 5))
        ->toEqual([new HttpAnswer(status: 301, failure: HttpAnswer::REDIRECTS)])
        ->and($asked)->toBe(2 * (HttpProbe::MAX_REDIRECTS + 1));
});

it('takes a redirect to another protocol as a failed connection', function (): void {
    Http::fake(fn () => Http::response('', 302, ['Location' => 'ftp://bestanden.example/uitslagen.pdf']));

    expect(HttpProbe::probe(['https://kort.example/x'], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::CONNECTION)]);

    Http::assertSentCount(1);
});

it('asks its own site as it is, also when that runs on this machine or a private network', function (string $site, string $url): void {
    config(['app.url' => $site]);
    HostAddresses::resolveUsing(fn (): array => ['10.0.0.2']);
    $sent = [];
    Http::fake(function (Request $request, array $options) use (&$sent) {
        $sent[] = $options;

        return Http::response('', 200);
    });

    expect(HttpProbe::probe([$url], 10, 5))->toEqual([new HttpAnswer(status: 200)])
        ->and($sent[0])->not->toHaveKey('curl');
})->with([
    'localhost' => ['http://localhost', 'http://localhost/competitie-2024'],
    'the workbench' => ['http://127.0.0.1:8000', 'http://127.0.0.1:8000/competitie-2024'],
    'with www' => ['https://ttvmerwestad.example', 'https://www.ttvmerwestad.example/lid-worden'],
    'over http' => ['https://ttvmerwestad.example', 'http://ttvmerwestad.example/lid-worden'],
]);

it('takes only the port of its own site for the site itself', function (string $site, string $url): void {
    config(['app.url' => $site]);
    HostAddresses::resolveUsing(fn (): array => ['10.0.0.2']);
    Http::fake();

    expect(HttpProbe::probe([$url], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::BLOCKED)]);

    Http::assertNothingSent();
})->with([
    'another port of the workbench' => ['http://127.0.0.1:8000', 'http://127.0.0.1:6379/'],
    'the default port next to the workbench' => ['http://127.0.0.1:8000', 'http://127.0.0.1/'],
    'another port of a site on a private network' => ['https://ttvmerwestad.example', 'https://ttvmerwestad.example:6379/'],
]);

it('stops reading an answer once its headers are in, but follows a redirect', function (): void {
    $stop = HttpProbe::stopAfterHeaders();

    expect(fn () => $stop(new PsrResponse(200)))->toThrow(RuntimeException::class)
        ->and(fn () => $stop(new PsrResponse(404)))->toThrow(RuntimeException::class)
        ->and($stop(new PsrResponse(301)))->toBeNull();
});
