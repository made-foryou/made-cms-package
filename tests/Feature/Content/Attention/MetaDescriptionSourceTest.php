<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Attention\MetaDescriptionSource;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Page;

it('asks for a description Google shows a page without', function (?string $description): void {
    $page = Page::factory()->published()->create(['meta_description' => $description]);

    expect((new MetaDescriptionSource)->items($page, new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High),
    ]);
})->with([null, '', '   ']);

it('leaves a page with a description alone', function (): void {
    $page = Page::factory()->published()->create(['meta_description' => 'Alle teams van de club.']);

    expect((new MetaDescriptionSource)->items($page, new AttentionContext))->toBe([]);
});

it('leaves a page alone that Google does not show', function (Closure $page): void {
    expect((new MetaDescriptionSource)->items($page(), new AttentionContext))->toBe([]);
})->with([
    'never published' => [static fn (): Page => Page::factory()->create()],
    'noindex' => [static fn (): Page => Page::factory()->published()->create(['indexable' => false])],
    'hidden' => [static fn (): Page => Page::factory()->published()->hidden()->create()],
]);

it('leaves an article alone that Google gives its summary or the opening of its text', function (): void {
    useStripTypes();
    $overview = newsOverview();
    $summed = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['summary' => 'Kom kijken op de open dag.']);
    $texted = Page::factory()->article($overview)->published()->at('/nieuws/toernooi')
        ->withStrips([storedStrip('hero', ['intro' => 'Het toernooi trok spelers uit het hele land.'])])
        ->create();

    expect((new MetaDescriptionSource)->items($summed, new AttentionContext))->toBe([])
        ->and((new MetaDescriptionSource)->items($texted, new AttentionContext))->toBe([]);
});

it('asks for a description of an article on the site without a summary or a text', function (): void {
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->create();

    expect((new MetaDescriptionSource)->items($article, new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High),
    ]);
});
