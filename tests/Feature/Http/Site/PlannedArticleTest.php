<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\PlannedArticle;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

it('gives the site the planned articles with only their title, the moment in the timezone of the app and their photo', function (): void {
    config(['app.timezone' => 'Europe/Amsterdam']);
    $later = Page::factory()->article($this->overview)->scheduledAt(CarbonImmutable::parse('2026-12-21 09:00:00', 'UTC'))
        ->create(['title' => 'Later']);
    $first = Page::factory()->article($this->overview)->scheduledAt(CarbonImmutable::parse('2026-12-20 09:00:00', 'UTC'))
        ->withDraft([storedStrip('hero', ['intro' => 'Nog geheim.'])])
        ->create(['title' => 'De *najaarscompetitie*', 'summary' => 'Ook geheim.']);

    $planned = PlannedArticle::all();

    expect(array_map(fn (PlannedArticle $article): int => $article->id, $planned))->toBe([$first->id, $later->id])
        ->and($planned[0]->date->getTimezone()->getName())->toBe('Europe/Amsterdam')
        ->and($planned[0]->toArray())->toBe([
            'id' => $first->id,
            'title' => 'De *najaarscompetitie*',
            'date' => '2026-12-20T10:00:00+01:00',
            'photo' => null,
        ])
        ->and(json_decode((string) json_encode($planned[0]), true))->toBe($planned[0]->toArray());
});

it('gives nothing when no article is planned', function (): void {
    Page::factory()->article($this->overview)->published()->create();

    expect(PlannedArticle::all())->toBe([]);
});
