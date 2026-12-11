<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Attention\ArticleSummarySource;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Page;

it('asks for the summary of an article without one', function (): void {
    $article = Page::factory()->article(newsOverview())->create(['summary' => null]);

    expect((new ArticleSummarySource)->items($article, new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::ArticleSummaryMissing, AttentionSeverity::Low),
    ]);
});

it('leaves an article with a summary alone, and a page of the tree', function (): void {
    $article = Page::factory()->article(newsOverview())->create(['summary' => 'Kom kijken op de open dag.']);

    expect((new ArticleSummarySource)->items($article, new AttentionContext))->toBe([])
        ->and((new ArticleSummarySource)->items(Page::factory()->create(), new AttentionContext))->toBe([]);
});

it('asks for the summary of an article on the site that has a text Google takes instead', function (): void {
    useStripTypes();
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')
        ->withStrips([storedStrip('hero', ['intro' => 'De open dag was een groot succes.'])])
        ->create(['summary' => null]);

    expect((new ArticleSummarySource)->items($article, new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::ArticleSummaryMissing, AttentionSeverity::Low),
    ]);
});

it('leaves an article on the site without a summary or a text to the description in Google, which asks for it', function (): void {
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->create(['summary' => null]);

    expect((new ArticleSummarySource)->items($article, new AttentionContext))->toBe([]);
});
