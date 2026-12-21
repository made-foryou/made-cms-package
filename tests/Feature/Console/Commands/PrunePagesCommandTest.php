<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;
use Made\CmsPackage\Forms\Models\FormSubmission;

it('removes pages deleted more than the kept days ago and says how many', function (): void {
    $old = Page::factory()->deletedAt(now()->subDays(31))->create();
    $recent = Page::factory()->deletedAt(now()->subDays(29))->create();

    $this->artisan('made-cms:prune')
        ->expectsOutputToContain('1 pagina definitief verwijderd.')
        ->assertSuccessful();

    expect(Page::query()->withTrashed()->find($old->id))->toBeNull()
        ->and(Page::query()->withTrashed()->find($recent->id))->not->toBeNull();
});

it('removes the versions of a page past the kept number and says how many', function (): void {
    config(['made-cms-package.pages.keep_versions' => 2]);
    $page = Page::factory()->create();
    PageVersion::factory()->for($page)->count(5)->sequence(fn ($sequence): array => ['number' => $sequence->index + 1])->create();

    $this->artisan('made-cms:prune')
        ->expectsOutputToContain('3 oudere versies opgeruimd.')
        ->assertSuccessful();

    expect(PageVersion::query()->ofPage($page)->count())->toBe(2);
});

it('removes the old counts of the addresses and the dead doors no one tries any more, and says how many', function (): void {
    AddressHit::factory()->daysAgo(91)->create();
    AddressHit::factory()->daysAgo(95)->at('/ander-adres')->create();
    NotFoundPath::factory()->at('/oud')->seen(CarbonImmutable::now()->subDays(100))->create();
    NotFoundPath::factory()->at('/wp-admin')->create();
    NotFoundPath::factory()->at('/xmlrpc.php')->ignoredAt(CarbonImmutable::now())->create();

    $this->artisan('made-cms:prune')
        ->expectsOutputToContain('2 oude tellingen van adressen opgeruimd.')
        ->expectsOutputToContain('1 dichte deur opgeruimd die niemand meer probeerde.')
        ->expectsOutputToContain('2 dichte deuren opgeruimd op adressen waar bots zoeken, met hun tellingen.')
        ->assertSuccessful();

    expect(AddressHit::query()->exists())->toBeFalse()
        ->and(NotFoundPath::query()->exists())->toBeFalse();
});

it('removes the submissions that could not be mailed in the days they are kept, and says how many', function (): void {
    FormSubmission::factory()->count(2)->create(['created_at' => now()->subDays(31)]);
    FormSubmission::factory()->create(['created_at' => now()->subDays(29)]);

    $this->artisan('made-cms:prune')
        ->expectsOutputToContain('2 inzendingen opgeruimd die na 30 dagen nog niet gemaild waren.')
        ->assertSuccessful();

    expect(FormSubmission::query()->count())->toBe(1);
});

it('says when there was nothing to remove', function (): void {
    $this->artisan('made-cms:prune')
        ->expectsOutputToContain('Geen pagina’s definitief verwijderd.')
        ->expectsOutputToContain('Geen oudere versies opgeruimd.')
        ->expectsOutputToContain('Geen oude tellingen van adressen opgeruimd.')
        ->expectsOutputToContain('Geen dichte deuren opgeruimd.')
        ->expectsOutputToContain('Geen dichte deuren opgeruimd op adressen waar bots zoeken.')
        ->expectsOutputToContain('Geen inzendingen opgeruimd die na 30 dagen nog niet gemaild waren.')
        ->assertSuccessful();
});
