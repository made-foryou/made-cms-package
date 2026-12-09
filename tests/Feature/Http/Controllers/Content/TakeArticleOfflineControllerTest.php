<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00:00'));
    useCollections();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create();
    $this->actingAs($this->writer, 'made-cms');
    $this->article = Page::factory()->article(newsOverview())->published()->datedAt(CarbonImmutable::parse('2026-10-15 09:00'))
        ->at('/nieuws/open-dag')->withStrips([storedStrip()])->create(['title' => 'Open dag']);
});

it('takes the article off the site, back at the card, which says so and offers to publish it again', function (): void {
    $this->from('/made-cms/news/'.$this->article->id)->post('made-cms/news/'.$this->article->id.'/offline')
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasNoErrors();

    $stored = Page::query()->findOrFail($this->article->id);

    expect($stored->status)->toBe(PageStatus::Draft)
        ->and($stored->dated_at?->toDateTimeString())->toBe('2026-10-15 09:00:00')
        ->and($stored->updated_by)->toBe($this->writer->id);

    expect((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->toContain('Van de site gehaald. Publiceer het weer wanneer je wilt.')
        ->toContain('>Publiceren</button>');
});

it('says so when the article is not on the site anymore', function (): void {
    $this->article->update(['status' => PageStatus::Draft]);

    $this->from('/made-cms/news/'.$this->article->id)->post('made-cms/news/'.$this->article->id.'/offline')
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasErrors(['publish' => 'Het bericht staat al niet op de site.']);
});

it('refuses an editor who does not open the news and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    $this->post('made-cms/news/'.$page->id.'/offline')->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->post('made-cms/news/'.$this->article->id.'/offline')
        ->assertForbidden();

    expect(Page::query()->findOrFail($this->article->id)->status)->toBe(PageStatus::Published)
        ->and(Page::query()->findOrFail($page->id)->status)->toBe(PageStatus::Published);
});
