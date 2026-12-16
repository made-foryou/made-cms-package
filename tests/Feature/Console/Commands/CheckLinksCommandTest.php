<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
    Http::preventStrayRequests();
});

it('checks the addresses the site uses and says how they stand', function (): void {
    Http::fake(fn ($request) => Http::response('', str_contains($request->url(), 'weg') ? 404 : 200));

    foreach (['https://nttb.example/uitslagen', '/competitie-weg'] as $url) {
        LinkUsage::factory()->create([
            'link_id' => Link::factory()->create(['url' => $url, 'target_key' => LinkTarget::from(['url' => $url])?->key()])->id,
        ]);
    }

    $this->artisan('made-cms:links:check')
        ->expectsOutputToContain('2 adressen nagelopen. Werkt: 1 · Gebroken: 1 · Niet te controleren: 0 · Eén keer mislukt: 0.')
        ->assertSuccessful();

    expect(Link::query()->where('check_status', LinkCheckStatus::Broken)->count())->toBe(1);
});

it('checks when it is run by hand, also with the nightly check switched off', function (): void {
    config(['made-cms-package.links.check.enabled' => false]);
    Http::fake();

    $this->artisan('made-cms:links:check')
        ->expectsOutputToContain('Geen adressen nagelopen: de site linkt naar geen enkel adres.')
        ->assertSuccessful();
});

it('leaves the round to one that runs already', function (): void {
    Http::fake();
    StartLinkCheck::claim();
    LinkUsage::factory()->create(['link_id' => Link::factory()->create()->id]);

    $this->artisan('made-cms:links:check')
        ->expectsOutputToContain('Er loopt al een controle van de links.')
        ->assertSuccessful();

    Http::assertNothingSent();
    expect(StartLinkCheck::since())->not->toBeNull();
});

it('makes way for the next round when it is done', function (): void {
    Http::fake();

    $this->artisan('made-cms:links:check')->assertSuccessful();

    expect(StartLinkCheck::since())->toBeNull();
});
