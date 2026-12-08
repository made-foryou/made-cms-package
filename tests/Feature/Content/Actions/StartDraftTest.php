<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\StartDraft;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\PageTypes\Valid\Nested\LandingPage;
use Made\CmsPackage\Tests\Fixtures\PageTypes\Valid\TeamPage;

beforeEach(function (): void {
    usePageTypes();
});

it('puts the strips a page of a type starts with in its draft, in their order, each under an id of its own', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->create();

    StartDraft::run($page, new TeamPage, $editor->id);

    $stored = Page::query()->findOrFail($page->id);
    $draft = $stored->draft_strips ?? [];

    expect(array_column($draft, 'type'))->toBe(['hero', 'cards'])
        ->and(array_column($draft, 'visible'))->toBe([true, true])
        ->and($draft[0]['id'] ?? null)->toBeUuid()
        ->and($draft[0]['id'] ?? null)->not->toBe($draft[1]['id'] ?? null)
        ->and($draft[0]['values']['kop'] ?? null)->toBe('Welkom')
        ->and($stored->strips)->toBe([])
        ->and($stored->draft_started_at)->not->toBeNull()
        ->and($stored->updated_by)->toBe($editor->id)
        ->and($page->draft_strips)->toBeStoredAs($stored->draft_strips);
});

it('leaves the page without a draft when its type starts with no strips', function (): void {
    $page = Page::factory()->create();

    StartDraft::run($page, new LandingPage, null);

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->draft_strips)->toBeNull()
        ->and($stored->draft_started_at)->toBeNull();
});
