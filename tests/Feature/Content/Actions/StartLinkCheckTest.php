<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;

use function Illuminate\Support\defer;

beforeEach(function (): void {
    config(['app.url' => 'https://site.example']);
    Http::preventStrayRequests();
    $this->travelTo(CarbonImmutable::parse('2026-12-16 14:02:00'));
    $this->link = Link::factory()->create(['url' => 'https://example.org/agenda', 'target_key' => LinkTarget::from(['url' => 'https://example.org/agenda'])?->key()]);
    LinkUsage::factory()->create(['link_id' => $this->link->id]);
});

it('checks every address after the answer is sent', function (): void {
    Http::fake(['*' => Http::response()]);

    expect(StartLinkCheck::run())->toBeTrue()
        ->and(StartLinkCheck::since())->toEqual(CarbonImmutable::parse('2026-12-16 14:02:00'))
        ->and($this->link->refresh()->checked_at)->toBeNull();

    defer()->invoke();

    expect($this->link->refresh()->check_status)->toBe(LinkCheckStatus::Works)
        ->and(StartLinkCheck::since())->toBeNull();
});

it('starts no second round while one runs', function (): void {
    Http::fake(['*' => Http::response()]);

    expect(StartLinkCheck::run())->toBeTrue()
        ->and(StartLinkCheck::run())->toBeFalse();

    defer()->invoke();

    Http::assertSentCount(1);
    expect(StartLinkCheck::run())->toBeTrue();
});

it('makes way for a new round after one that failed, or that never came to its end', function (): void {
    Http::fake(static fn () => throw new RuntimeException('The network is gone'));
    StartLinkCheck::run();

    try {
        defer()->invoke();
    } catch (RuntimeException) {
        // The framework reports it; the round is over all the same.
    }

    expect(StartLinkCheck::since())->toBeNull()
        ->and(StartLinkCheck::run())->toBeTrue();

    $this->travel(StartLinkCheck::MINUTES)->minutes();
    $this->travel(1)->seconds();

    expect(StartLinkCheck::since())->toBeNull()
        ->and(StartLinkCheck::run())->toBeTrue();
});

it('starts a round on a site whose cache keeps nothing', function (): void {
    Http::fake(['*' => Http::response()]);
    config(['cache.stores.nothing' => ['driver' => 'null'], 'cache.default' => 'nothing']);
    Cache::purge();

    expect(StartLinkCheck::run())->toBeTrue()
        ->and(StartLinkCheck::since())->toBeNull();

    defer()->invoke();

    expect($this->link->refresh()->check_status)->toBe(LinkCheckStatus::Works);
});
