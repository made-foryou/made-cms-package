<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Content\Actions\CheckLink;
use Made\CmsPackage\Content\Actions\CheckLinks;
use Made\CmsPackage\Content\Data\CheckedLinks;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
    Http::preventStrayRequests();
});

/**
 * An address a place of a published page links to.
 */
function usedAddress(string $url): Link
{
    $link = Link::factory()->create(['url' => $url, 'target_key' => LinkTarget::from(['url' => $url])?->key()]);
    LinkUsage::factory()->create(['link_id' => $link->id]);

    return $link;
}

/**
 * The fake web of these tests: a path with "weg" is not there, a host with "oud" does not exist, "slot" refuses the
 * check, the rest answers.
 */
function fakeWeb(): void
{
    Http::fake(function (Request $request): PromiseInterface {
        if (str_contains($request->url(), 'oud')) {
            return Create::rejectionFor(new ConnectException('cURL error 6: Could not resolve host', $request->toPsrRequest()));
        }

        return Http::response('', match (true) {
            str_contains($request->url(), 'weg') => 404,
            str_contains($request->url(), 'slot') => 403,
            default => 200,
        });
    });
}

it('checks every address the site uses and says how they stand', function (): void {
    fakeWeb();
    $works = usedAddress('https://nttb.example/uitslagen');
    $gone = usedAddress('/competitie-weg');
    $failing = usedAddress('https://oud-forum.example');
    $refusing = usedAddress('https://slot.example/leden');

    $checked = CheckLinks::run();

    expect($checked)->toEqual(new CheckedLinks(addresses: 4, works: 1, broken: 1, cannotCheck: 1, failing: 1))
        ->and($works->refresh()->check_status)->toBe(LinkCheckStatus::Works)
        ->and($gone->refresh()->check_status)->toBe(LinkCheckStatus::Broken)
        ->and($gone->check_reason)->toBe(LinkProblem::NotFound)
        ->and($failing->refresh()->check_status)->toBeNull()
        ->and($failing->check_failures)->toBe(1)
        ->and($refusing->refresh()->check_status)->toBe(LinkCheckStatus::CannotCheck);

    expect(CheckLinks::run())->toEqual(new CheckedLinks(addresses: 4, works: 1, broken: 2, cannotCheck: 1, failing: 0))
        ->and($failing->refresh()->check_status)->toBe(LinkCheckStatus::Broken);
});

it('asks an address once, however many destinations and places have it', function (): void {
    fakeWeb();
    $path = usedAddress('/competitie-2024');
    $full = usedAddress('https://ttvmerwestad.example/competitie-2024');

    CheckLinks::run();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://ttvmerwestad.example/competitie-2024');
    expect($path->refresh()->check_status)->toBe(LinkCheckStatus::Works)
        ->and($full->refresh()->check_status)->toBe(LinkCheckStatus::Works);
});

it('notes every address of a round at the moment the round began', function (): void {
    fakeWeb();
    $this->travelTo(CarbonImmutable::parse('2026-12-02 03:10:00'));
    $first = usedAddress('https://nttb.example/uitslagen');
    $second = usedAddress('https://dordrechtsport.example');

    CheckLinks::run();

    expect($first->refresh()->checked_at?->toDateTimeString())->toBe('2026-12-02 03:10:00')
        ->and($second->refresh()->checked_at?->toDateTimeString())->toBe('2026-12-02 03:10:00');
});

it('asks nothing for an anchor and leaves it unchecked', function (): void {
    fakeWeb();
    $anchor = usedAddress('#lid-worden');

    expect(CheckLinks::run())->toEqual(new CheckedLinks(addresses: 0, works: 0, broken: 0, cannotCheck: 0, failing: 0))
        ->and($anchor->refresh()->checked_at)->toBeNull();

    Http::assertNothingSent();
});

it('never asks an address on the server itself or a network behind it, however it is written', function (string $url): void {
    Http::fake();
    $link = usedAddress($url);

    CheckLinks::run();

    expect($link->refresh()->check_reason)->toBe(LinkProblem::Blocked)
        ->and($link->http_status)->toBeNull();

    Http::assertNothingSent();
})->with([
    'shortened' => ['http://127.1:6379/'],
    'one number' => ['http://2130706433/'],
]);

it('asks nothing when the site uses no address', function (): void {
    Http::fake();
    Link::factory()->toPage(Page::factory()->published()->create())->create();
    Link::factory()->create();

    expect(CheckLinks::run()->addresses)->toBe(0);

    Http::assertNothingSent();
});

it('waits as long as config says, and asks as many at a time', function (): void {
    config(['made-cms-package.links.check.timeout' => 4, 'made-cms-package.links.check.concurrency' => '2']);

    expect(CheckLinks::timeout())->toBe(4)
        ->and(CheckLinks::concurrency())->toBe(2);
});

it('waits ten seconds and asks five at a time unless config says something it can use', function (mixed $value): void {
    config(['made-cms-package.links.check.timeout' => $value, 'made-cms-package.links.check.concurrency' => $value]);

    expect(CheckLinks::timeout())->toBe(10)
        ->and(CheckLinks::concurrency())->toBe(5);
})->with([
    'nothing' => [null],
    'no number' => ['snel'],
    'zero' => [0],
    'below zero' => [-3],
]);

it('keeps the time and the number within bounds', function (): void {
    config(['made-cms-package.links.check.timeout' => 600, 'made-cms-package.links.check.concurrency' => 500]);

    expect(CheckLinks::timeout())->toBe(CheckLinks::MAX_TIMEOUT)
        ->and(CheckLinks::concurrency())->toBe(CheckLinks::MAX_CONCURRENCY);
});

it('checks one destination at once', function (): void {
    fakeWeb();
    $link = Link::factory()->create(['url' => '/lid-worden-weg', 'target_key' => LinkTarget::from(['url' => '/lid-worden-weg'])?->key()]);

    $checked = CheckLink::run($link);

    expect($checked->check_status)->toBe(LinkCheckStatus::Broken)
        ->and($checked->http_status)->toBe(404);
});

it('asks nothing for a destination that is no address on the web', function (Closure $link): void {
    Http::fake();

    $checked = CheckLink::run($link());

    expect($checked->checked_at)->toBeNull();
    Http::assertNothingSent();
})->with([
    'a page' => [fn (): Link => Link::factory()->toPage(Page::factory()->published()->create())->create()],
    'an anchor' => [fn (): Link => Link::factory()->create(['url' => '#lid-worden', 'target_key' => LinkTarget::from(['url' => '#lid-worden'])?->key()])],
]);
