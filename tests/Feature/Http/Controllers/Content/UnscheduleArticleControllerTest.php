<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00:00'));
    useCollections();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create();
    $this->actingAs($this->writer, 'made-cms');
    $this->article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->withDraft([storedStrip()])
        ->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))->create(['title' => 'Open dag']);
});

it('takes the plan away and keeps the draft, back at the card, which says so', function (): void {
    $this->from('/made-cms/news/'.$this->article->id)->delete('made-cms/news/'.$this->article->id.'/schedule')
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren');

    $stored = Page::query()->findOrFail($this->article->id);

    expect($stored->publish_at)->toBeNull()
        ->and($stored->draft_strips)->not->toBeNull()
        ->and($stored->updated_by)->toBe($this->writer->id);

    expect((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->toContain('De planning is weggehaald. Het concept staat nog klaar.');
});

it('refuses an editor who does not open the news and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->at('/over-ons')->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))->create();

    $this->delete('made-cms/news/'.$page->id.'/schedule')->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->delete('made-cms/news/'.$this->article->id.'/schedule')
        ->assertForbidden();

    expect(Page::query()->findOrFail($this->article->id)->publish_at)->not->toBeNull()
        ->and(Page::query()->findOrFail($page->id)->publish_at)->not->toBeNull();
});
