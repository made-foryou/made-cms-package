<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Builders\RedirectBuilder;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('uses the custom builder for redirects', function (): void {
    expect(Redirect::query())->toBeInstanceOf(RedirectBuilder::class);
});

it('reads a stored redirect in its own types, with its address and its destination', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()->at('/lid-worden')->create();
    $redirect = Redirect::factory()->at('/inschrijven')->toPage($page)->temporary('2026-08-31')->create([
        'origin' => RedirectOrigin::Imported,
        'last_used_at' => '2026-08-30 14:00:00',
        'created_by' => $editor->id,
    ]);

    $stored = Redirect::query()->with(['route', 'link'])->findOrFail($redirect->id);

    expect($stored->type)->toBe(RedirectType::Temporary)
        ->and($stored->origin)->toBe(RedirectOrigin::Imported)
        ->and($stored->ends_on?->toDateString())->toBe('2026-08-31')
        ->and($stored->last_used_at?->toDateTimeString())->toBe('2026-08-30 14:00:00')
        ->and($stored->created_by)->toBe($editor->id)
        ->and($stored->route?->path)->toBe('/inschrijven')
        ->and($stored->route?->routable?->is($stored))->toBeTrue()
        ->and($stored->link?->page_id)->toBe($page->id);
});

it('is permanent, made by hand, at an address of its own and without an end unless it says otherwise', function (): void {
    $stored = Redirect::factory()->create()->refresh();

    expect($stored->type)->toBe(RedirectType::Permanent)
        ->and($stored->origin)->toBe(RedirectOrigin::Manual)
        ->and($stored->ends_on)->toBeNull()
        ->and($stored->last_used_at)->toBeNull()
        ->and($stored->route()->exists())->toBeTrue();
});

it('shares the destination of a page with every other redirect and link that goes there', function (): void {
    $page = Page::factory()->published()->at('/lid-worden')->create();

    $first = Redirect::factory()->toPage($page)->create();
    $second = Redirect::factory()->toPage($page)->create();

    expect($second->link_id)->toBe($first->link_id);
});

it('keeps a redirect when the editor who made it is removed', function (): void {
    $editor = Editor::factory()->create();
    $redirect = Redirect::factory()->create(['created_by' => $editor->id]);

    $editor->delete();

    expect($redirect->refresh()->created_by)->toBeNull();
});

it('knows the page whose address it was, also once that page is in the bin', function (): void {
    $page = Page::factory()->create(['deleted_at' => now()]);
    $redirect = Redirect::factory()->fromPage($page)->create();

    expect(Redirect::query()->findOrFail($redirect->id)->fromPage?->is($page))->toBeTrue();
});
