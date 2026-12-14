<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\PreviewPageConversion;
use Made\CmsPackage\Content\Data\PageToArticle;
use Made\CmsPackage\Content\Enums\ConversionRefusal;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\PageVersion;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

it('tells what converting a page under the overview page does, without writing anything', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    $page = Page::factory()->published()->under($this->overview)->at('/nieuws/open-dag')->inOtherMenu('footer')->inOtherMenu('sidebar')->withTags('Jeugd', 'evenement')
        ->create(['title' => 'Open *dag*', 'slug' => 'open-dag', 'in_menu' => true, 'published_at' => CarbonImmutable::parse('2026-05-04 08:00:00')]);
    PageVersion::factory()->for($page)->number(2)->create(['published_at' => CarbonImmutable::parse('2026-03-02 09:15:00')]);

    $conversion = PreviewPageConversion::run(new PageToArticle($page->id, 'nieuws'));

    expect($conversion->pageId)->toBe($page->id)
        ->and($conversion->title)->toBe('Open *dag*')
        ->and($conversion->from->value)->toBe('/nieuws/open-dag')
        ->and($conversion->to->value)->toBe('/nieuws/open-dag')
        ->and($conversion->moves())->toBeFalse()
        ->and($conversion->datedAt?->toDateTimeString())->toBe('2026-03-02 09:15:00')
        ->and($conversion->menus)->toBe([Menus::MAIN, 'footer'])
        ->and($conversion->tags)->toBe(['evenement', 'Jeugd'])
        ->and($conversion->refusal)->toBeNull()
        ->and(Page::query()->findOrFail($page->id)->collection)->toBeNull()
        ->and(MenuItem::query()->ofPage($page)->count())->toBe(2)
        ->and(PageTag::query()->ofPage($page)->count())->toBe(2);
});

it('tells the address a page from elsewhere gets under the overview page, and that a draft is dated when it is published', function (): void {
    $club = Page::factory()->published()->at('/club')->create(['slug' => 'club']);
    $page = Page::factory()->under($club)->at('/club/jubileum')->create(['slug' => 'jubileum', 'in_menu' => false]);

    $conversion = PreviewPageConversion::run(new PageToArticle($page->id, 'nieuws'));

    expect($conversion->from->value)->toBe('/club/jubileum')
        ->and($conversion->to->value)->toBe('/nieuws/jubileum')
        ->and($conversion->moves())->toBeTrue()
        ->and($conversion->datedAt)->toBeNull()
        ->and($conversion->menus)->toBe([])
        ->and($conversion->tags)->toBe([]);
});

it('names the strips the collection does not take, published or in the draft, which stay but cannot be added again', function (): void {
    $page = Page::factory()->published()->under($this->overview)->at('/nieuws/open-dag')
        ->withStrips([storedStrip('hero'), storedStrip('tekst'), storedStrip('tekst')])->withDraft([storedStrip('hero'), storedStrip('fotos')])
        ->create(['slug' => 'open-dag']);

    expect(PreviewPageConversion::run(new PageToArticle($page->id, 'nieuws'))->disallowedStrips)->toBe(['tekst', 'fotos']);
});

it('tells why a page cannot be converted', function (): void {
    $page = Page::factory()->under($this->overview)->at('/nieuws/archief')->create(['slug' => 'archief']);
    Page::factory()->under($page)->create();

    expect(PreviewPageConversion::run(new PageToArticle($page->id, 'nieuws'))->refusal)->toBe(ConversionRefusal::HasChildren);
});

it('refuses a page that is deleted or not there, a collection the site does not have and a site without an overview page', function (): void {
    $deleted = Page::factory()->under($this->overview)->deletedAt(CarbonImmutable::now())->create();
    $page = Page::factory()->under($this->overview)->create();

    expect(fn () => PreviewPageConversion::run(new PageToArticle($deleted->id, 'nieuws')))->toThrow(PageNotFound::class)
        ->and(fn () => PreviewPageConversion::run(new PageToArticle(missingId(), 'nieuws')))->toThrow(PageNotFound::class)
        ->and(fn () => PreviewPageConversion::run(new PageToArticle($page->id, 'blog')))->toThrow(UnknownCollection::class);

    $this->overview->update(['type' => null]);

    expect(fn () => PreviewPageConversion::run(new PageToArticle($page->id, 'nieuws')))->toThrow(OverviewPageMissing::class);
});
