<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);

    $this->teams = Page::factory()->published()->at('/teams-overzicht')->create(['title' => 'Teams', 'slug' => 'teams-overzicht']);

    servePages();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('says in the basics that the address the page left sends its visitors on, which then opens the page', function (): void {
    $screen = visit('/made-cms/pages/'.$this->teams->id)->resize(1280, 800);

    $screen->clear('#made-cms-slug')
        ->type('#made-cms-slug', 'teams')
        ->click('section[aria-labelledby="made-cms-basis"] form button[type="submit"]')
        ->assertSee('/teams-overzicht stuurt nu door naar /teams, permanent.')
        ->assertSee('Eerder /teams-overzicht. Dat adres stuurt nu door naar dit.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => [location.hash, document.querySelector('#made-cms-basis').getBoundingClientRect().top < innerHeight]"))
        ->toBe(['#made-cms-basis', true]);

    visit('/teams-overzicht')->assertPathIs('/teams');
});
