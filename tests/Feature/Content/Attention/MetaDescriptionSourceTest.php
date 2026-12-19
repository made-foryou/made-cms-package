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

    expect((new MetaDescriptionSource)->items($page, attentionContextOf($page)))->toEqual([
        new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High),
    ]);
})->with([null, '', '   ']);

it('leaves a page with a description alone', function (): void {
    $page = Page::factory()->published()->create(['meta_description' => 'Alle teams van de club.']);

    expect((new MetaDescriptionSource)->items($page, attentionContextOf($page)))->toBe([]);
});

it('leaves a page alone that Google does not show', function (Closure $page): void {
    expect((new MetaDescriptionSource)->items($shown = $page(), attentionContextOf($shown)))->toBe([]);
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

    expect((new MetaDescriptionSource)->items($summed, attentionContextOf($summed)))->toBe([])
        ->and((new MetaDescriptionSource)->items($texted, attentionContextOf($texted)))->toBe([]);
});

it('asks for a description of an article on the site without a summary or a text', function (): void {
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->create();

    expect((new MetaDescriptionSource)->items($article, attentionContextOf($article)))->toEqual([
        new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High),
    ]);
});

it('reads how the page does in Google from the context, and says nothing without it', function (): void {
    $page = Page::factory()->published()->at('/locatie')->withMeta('Locatie', 'Waar we spelen.')->create();
    $context = new AttentionContext(measures: [$page->id => measureInGoogle('Locatie', null)]);

    expect((new MetaDescriptionSource)->items($page, $context))->toEqual([
        new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High),
    ])->and((new MetaDescriptionSource)->items($page, new AttentionContext))->toBe([]);
});
