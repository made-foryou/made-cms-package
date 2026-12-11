<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Http\Cms\CardWords;
use Made\CmsPackage\Http\Cms\PageNote;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00'));
});

it('says what a page asks for attention, then the draft of a published page since when it began', function (): void {
    $attention = new PageAttention([new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High)]);

    expect(PageNote::of($attention, true, true, CarbonImmutable::parse('2026-10-03 10:00'), CardWords::page(), 'nl'))
        ->toBe([trans_choice('made-cms-package::pages.show.attention.reasons.meta_description_missing.short', 1, [], 'nl'), 'concept sinds 3 okt']);
});

it('says nothing of the draft of a page that was never published, nor of one that waited too long', function (): void {
    $stale = new PageAttention([new AttentionItem(AttentionReason::StaleDraft, AttentionSeverity::High, ['days' => 30])]);

    expect(PageNote::of(new PageAttention([]), false, true, null, CardWords::page(), 'nl'))->toBe([])
        ->and(PageNote::of($stale, true, true, null, CardWords::page(), 'nl'))->toHaveCount(1)
        ->and(PageNote::of(new PageAttention([]), true, true, null, CardWords::page(), 'nl'))->toBe(['wijzigingen in concept']);
});

it('says the points of an article in the words of the news', function (): void {
    $attention = new PageAttention([
        new AttentionItem(AttentionReason::ArticlePhotoWithoutAlt, AttentionSeverity::Medium, ['media' => 7]),
        new AttentionItem(AttentionReason::ImageWithoutAlt, AttentionSeverity::Medium, ['count' => 2, 'media' => 8]),
        new AttentionItem(AttentionReason::MetaDescriptionMissing, AttentionSeverity::High),
    ]);

    expect(PageNote::of($attention, false, false, null, CardWords::article(), 'nl'))
        ->toBe(['foto zonder alt-tekst', '2 foto’s in de tekst zonder alt-tekst', 'samenvatting en tekst leeg']);
});

it('says whether a page that was never published is still empty', function (): void {
    expect(PageNote::unpublished(true, 'nl'))->toBe('nog leeg, nooit gepubliceerd')
        ->and(PageNote::unpublished(false, 'nl'))->toBe('nog niet gepubliceerd');
});

it('says when a page changed, with who did it when that is known', function (): void {
    expect(PageNote::changed(CarbonImmutable::parse('2026-10-20 09:00'), 'Menno', 'nl'))->toBe('20 okt · Menno')
        ->and(PageNote::changed(CarbonImmutable::parse('2026-10-20 09:00'), null, 'nl'))->toBe('20 okt');
});
