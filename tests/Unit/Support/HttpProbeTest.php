<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\Uri;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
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
    'too many redirects' => ['cURL error 47: Maximum (10) redirects followed', HttpAnswer::REDIRECTS],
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
]);

it('asks its own site, also when that runs on this machine', function (string $site, string $url): void {
    config(['app.url' => $site]);
    Http::fake(['*' => Http::response('', 200)]);

    expect(HttpProbe::probe([$url], 10, 5))->toEqual([new HttpAnswer(status: 200)]);
})->with([
    'localhost' => ['http://localhost', 'http://localhost/competitie-2024'],
    'the workbench' => ['http://127.0.0.1:8000', 'http://127.0.0.1:8000/competitie-2024'],
    'with www' => ['https://ttvmerwestad.example', 'https://www.ttvmerwestad.example/lid-worden'],
]);

it('stops reading an answer once its headers are in, but follows a redirect', function (): void {
    $stop = HttpProbe::stopAfterHeaders();

    expect(fn () => $stop(new PsrResponse(200)))->toThrow(RuntimeException::class)
        ->and(fn () => $stop(new PsrResponse(404)))->toThrow(RuntimeException::class)
        ->and($stop(new PsrResponse(301)))->toBeNull();
});

it('refuses a redirect to this machine or a private network, but not to its own site', function (): void {
    $refuse = HttpProbe::refuseBlockedRedirects();
    $request = new PsrRequest('GET', 'https://kort.example/x');

    expect(fn () => $refuse($request, new PsrResponse(302), new Uri('http://169.254.169.254/latest')))
        ->toThrow(ConnectException::class, HttpProbe::REFUSED)
        ->and($refuse($request, new PsrResponse(302), new Uri('https://nttb.example/uitslagen')))->toBeNull()
        ->and($refuse($request, new PsrResponse(302), new Uri('https://ttvmerwestad.example/lid-worden')))->toBeNull();
});

it('takes a refused redirect as a blocked address', function (): void {
    Http::fake(fn (Request $request) => failedProbeConnection($request, HttpProbe::REFUSED));

    expect(HttpProbe::probe(['https://kort.example/x'], 10, 5))->toEqual([new HttpAnswer(failure: HttpAnswer::BLOCKED)]);
});
