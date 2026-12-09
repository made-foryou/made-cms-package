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
    useStripTypes();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create();
    $this->actingAs($this->writer, 'made-cms');
    $this->article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')
        ->withDraft([storedStrip('cards', ['kaarten' => []], id: 'kaarten')])
        ->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))->create(['title' => 'Open dag']);
});

it('publishes the article at once and takes its plan along, back at the card, which says so once', function (): void {
    $this->from('/made-cms/news/'.$this->article->id)->post('made-cms/news/'.$this->article->id.'/publish')
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasNoErrors();

    $stored = Page::query()->findOrFail($this->article->id);

    expect($stored->status)->toBe(PageStatus::Published)
        ->and($stored->publish_at)->toBeNull()
        ->and($stored->dated_at?->toDateTimeString())->toBe('2026-10-22 12:00:00')
        ->and($stored->updated_by)->toBe($this->writer->id);

    $card = fn (): string => (string) $this->get('made-cms/news/'.$this->article->id)->getContent();

    expect($card())->toContain('Gepubliceerd: bezoekers zien het nu.')
        ->and($card())->not->toContain('Gepubliceerd: bezoekers zien het nu.');
});

it('goes back to the card when a strip stops the publication, and keeps the plan', function (): void {
    $this->article->update(['draft_strips' => [storedStrip('hero', ['kop' => null], id: 'hero')]]);

    $this->from('/made-cms/news/'.$this->article->id)->post('made-cms/news/'.$this->article->id.'/publish')
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasErrors(['publish' => 'Niet gepubliceerd: een strook houdt het tegen.']);

    $stored = Page::query()->findOrFail($this->article->id);

    expect($stored->status)->toBe(PageStatus::Draft)
        ->and($stored->publish_at?->toDateTimeString())->toBe('2026-11-01 09:00:00');
});

it('says there is nothing to publish for a live article without changes', function (): void {
    $this->article->update(['status' => PageStatus::Published, 'draft_strips' => null, 'publish_at' => null]);

    $this->from('/made-cms/news/'.$this->article->id)->post('made-cms/news/'.$this->article->id.'/publish')
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasErrors(['publish' => 'Er is niets te publiceren: het bericht staat al live zoals het is.']);
});

it('refuses an editor who does not open the news, answers 404 for a page of the tree and sends a guest to the login', function (): void {
    $page = Page::factory()->withDraft([])->at('/over-ons')->create();

    $this->post('made-cms/news/'.$page->id.'/publish')->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->post('made-cms/news/'.$this->article->id.'/publish')
        ->assertForbidden();

    auth('made-cms')->logout();

    $this->post('made-cms/news/'.$this->article->id.'/publish')->assertRedirect(route('made-cms-package.login'));

    expect(Page::query()->findOrFail($this->article->id)->status)->toBe(PageStatus::Draft);
});
