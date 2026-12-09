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
    $this->article = Page::factory()->article(newsOverview())->published()->datedAt(CarbonImmutable::parse('2026-10-15 09:30'))
        ->at('/nieuws/open-dag')->create(['title' => 'Open dag']);
});

it('gives the article another day and keeps its time, back at the card, which says so', function (): void {
    $this->from('/made-cms/news/'.$this->article->id)->put('made-cms/news/'.$this->article->id.'/date', ['dated_on' => '2026-09-01'])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasNoErrors();

    $stored = Page::query()->findOrFail($this->article->id);

    expect($stored->dated_at?->toDateTimeString())->toBe('2026-09-01 09:30:00')
        ->and($stored->updated_by)->toBe($this->writer->id);

    expect((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->toContain('De datum is opgeslagen.')
        ->toContain('Datum bij het bericht: 1 september');
});

it('refuses a day after today, no day, or an article without a date, back at the card with what was typed', function (?string $dated, string $typed, string $error): void {
    $this->article->forceFill(['dated_at' => $dated === null ? null : CarbonImmutable::parse($dated)])->save();

    $this->from('/made-cms/news/'.$this->article->id)->put('made-cms/news/'.$this->article->id.'/date', ['dated_on' => $typed])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-publiceren')
        ->assertSessionHasErrors(['dated_on' => $error])
        ->assertSessionHasInput('dated_on', $typed);

    expect(Page::query()->findOrFail($this->article->id)->dated_at?->toDateTimeString())
        ->toBe($dated === null ? null : CarbonImmutable::parse($dated)->toDateTimeString());
})->with([
    'a day after today' => ['2026-10-15 09:30', '2026-10-23', 'Kies vandaag of een dag ervoor. Wil je het later laten verschijnen, plan het dan in.'],
    'no day' => ['2026-10-15 09:30', '15 oktober', 'Kies een datum.'],
    'no date yet' => [null, '2026-10-01', 'Het bericht krijgt zijn datum bij de eerste publicatie.'],
]);

it('refuses an editor who does not open the news and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    $this->put('made-cms/news/'.$page->id.'/date', ['dated_on' => '2026-09-01'])->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->put('made-cms/news/'.$this->article->id.'/date', ['dated_on' => '2026-09-01'])
        ->assertForbidden();

    expect(Page::query()->findOrFail($this->article->id)->dated_at?->toDateTimeString())->toBe('2026-10-15 09:30:00');
});
