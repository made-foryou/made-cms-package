<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Attention\StaleDraftSource;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-21 12:00:00'));
});

/**
 * A published page whose draft began a number of days ago.
 */
function pageWithDraftOf(float $days): Page
{
    return Page::factory()->published()->withStrips([storedStrip(id: 'a')])
        ->withDraft([storedStrip(id: 'b')])
        ->draftSince(CarbonImmutable::now()->subHours((int) round($days * 24)))
        ->create();
}

it('asks for attention once the draft of a published page is open longer than the configured days', function (): void {
    expect((new StaleDraftSource)->items(pageWithDraftOf(6), new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::StaleDraft, AttentionSeverity::High, ['days' => 6]),
    ]);
});

it('counts whole days', function (): void {
    expect((new StaleDraftSource)->items(pageWithDraftOf(7.9), new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::StaleDraft, AttentionSeverity::High, ['days' => 7]),
    ]);
});

it('leaves a draft alone up to the configured days', function (float $days): void {
    expect((new StaleDraftSource)->items(pageWithDraftOf($days), new AttentionContext))->toBe([]);
})->with([0.0, 1.0, 5.0, 5.9]);

it('follows the days of the config', function (): void {
    config(['made-cms-package.pages.stale_draft_days' => 1]);

    expect((new StaleDraftSource)->items(pageWithDraftOf(2), new AttentionContext))->toHaveCount(1);
});

it('leaves a page alone that visitors never saw or that has no draft', function (Closure $page): void {
    expect((new StaleDraftSource)->items($page(), new AttentionContext))->toBe([]);
})->with([
    'never published' => [static fn (): Page => Page::factory()->withDraft([storedStrip()])->draftSince(CarbonImmutable::now()->subDays(30))->create()],
    'without a draft' => [static fn (): Page => Page::factory()->published()->withStrips([storedStrip()])->create()],
    'a draft of which the start is not known' => [static fn (): Page => Page::factory()->published()->withDraft([storedStrip()])->create(['draft_started_at' => null])],
    'a draft planned to go live' => [static fn (): Page => Page::factory()->published()->withDraft([storedStrip()])
        ->draftSince(CarbonImmutable::now()->subDays(30))->scheduledAt(CarbonImmutable::now()->addDays(3))->create()],
]);

/**
 * A published article whose draft began a number of days ago, or at a moment not known.
 */
function articleWithDraftOf(?float $days): Page
{
    $factory = Page::factory()->article(newsOverview())->published()->withStrips([storedStrip(id: 'a')])->withDraft([storedStrip(id: 'b')]);

    return $days === null
        ? $factory->create(['draft_started_at' => null])
        : $factory->draftSince(CarbonImmutable::now()->subHours((int) round($days * 24)))->create();
}

it('says at once on the screen of an article that visitors still see the version before its draft', function (?float $days): void {
    expect((new StaleDraftSource)->items(articleWithDraftOf($days), new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::UnpublishedChanges, AttentionSeverity::Low),
    ]);
})->with([
    'just begun' => [0.0],
    'up to the configured days' => [5.9],
    'of which the start is not known' => [null],
]);

it('asks for an article like for a page once its draft is open longer than the configured days', function (): void {
    expect((new StaleDraftSource)->items(articleWithDraftOf(6), new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::StaleDraft, AttentionSeverity::High, ['days' => 6]),
    ]);
});

it('leaves an article alone that visitors never saw, or whose draft is planned to go live', function (Closure $article): void {
    expect((new StaleDraftSource)->items($article(), new AttentionContext))->toBe([]);
})->with([
    'never published' => [static fn (): Page => Page::factory()->article(newsOverview())->withDraft([storedStrip()])->draftSince(CarbonImmutable::now()->subDays(30))->create()],
    'without a draft' => [static fn (): Page => Page::factory()->article(newsOverview())->published()->withStrips([storedStrip()])->create()],
    'a draft planned to go live' => [static fn (): Page => Page::factory()->article(newsOverview())->published()->withDraft([storedStrip()])
        ->draftSince(CarbonImmutable::now()->subDays(1))->scheduledAt(CarbonImmutable::now()->addDays(3))->create()],
]);
