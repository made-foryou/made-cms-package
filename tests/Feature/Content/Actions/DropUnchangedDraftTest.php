<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\DropUnchangedDraft;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

it('lets a draft fall away that changes nothing, with when it began', function (): void {
    $strips = [storedStrip('hero', ['kop' => 'Speel mee'], id: 'a')];
    $page = Page::factory()->published()->withStrips($strips)->withDraft($strips)->draftSince(CarbonImmutable::parse('2026-11-20 09:00:00'))->create();

    DropUnchangedDraft::run($page);

    expect($page->draft_strips)->toBeNull()
        ->and($page->draft_started_at)->toBeNull();
});

it('keeps a draft that changes something, and notes when a new one began', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00'));
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Speel mee'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Doe mee'], id: 'a')])
        ->create();

    DropUnchangedDraft::run($page);

    expect($page->draft_strips)->not->toBeNull()
        ->and($page->draft_started_at?->toDateTimeString())->toBe('2026-11-30 10:00:00');
});
