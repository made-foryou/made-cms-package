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
    $this->article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->withDraft([storedStrip()])->create(['title' => 'Open dag']);
});

it('plans the publication at the moment of the field, read in the timezone of the app, back at the card', function (): void {
    config(['app.timezone' => 'Europe/Amsterdam']);

    $this->from('/made-cms/news/'.$this->article->id)->put('made-cms/news/'.$this->article->id.'/schedule', ['publish_at' => '2026-11-01T09:00'])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasNoErrors();

    $stored = Page::query()->findOrFail($this->article->id);

    expect($stored->publish_at?->equalTo(CarbonImmutable::parse('2026-11-01 08:00:00', 'UTC')))->toBeTrue()
        ->and($stored->scheduled_by)->toBe($this->writer->id);

    expect((string) $this->get('made-cms/news/'.$this->article->id)->getContent())->toContain('Het moment is opgeslagen.');
});

it('refuses a moment that has passed or is no moment, back at the card with what was typed', function (string $typed, string $error): void {
    $this->from('/made-cms/news/'.$this->article->id)->put('made-cms/news/'.$this->article->id.'/schedule', ['publish_at' => $typed])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasErrors(['publish_at' => $error])
        ->assertSessionHasInput('publish_at', $typed);

    expect(Page::query()->findOrFail($this->article->id)->publish_at)->toBeNull();
})->with([
    'passed' => ['2026-10-01T09:00', 'Dat moment is al voorbij. Kies een moment in de toekomst.'],
    'no moment' => ['morgen', 'Kies de datum en de tijd waarop het verschijnt.'],
]);

it('refuses an editor who does not open the news and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $this->put('made-cms/news/'.$page->id.'/schedule', ['publish_at' => '2026-11-01T09:00'])->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->put('made-cms/news/'.$this->article->id.'/schedule', ['publish_at' => '2026-11-01T09:00'])
        ->assertForbidden();

    expect(Page::query()->findOrFail($this->article->id)->publish_at)->toBeNull();
});
