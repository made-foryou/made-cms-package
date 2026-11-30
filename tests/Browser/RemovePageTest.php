<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);

    $this->home = Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => 'home']);
    $this->location = Page::factory()->published()->under($this->home)->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);
    Redirect::factory()->at('/locatie-oud')->toPage($this->location)->create();

    servePages();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** The element that has the focus, by its text or its value. */
function focused(): string
{
    return '() => document.activeElement.value || document.activeElement.textContent.trim()';
}

it('asks where visitors go, says what removing does, and sends the old address on to the destination', function (): void {
    $screen = visit('/made-cms/pages/'.$this->location->id)->resize(1280, 800);

    $screen->click('a[href*="delete=ask"]')
        ->assertSee('Locatie weghalen · stap 1 van 2')
        ->assertSee('Waar moeten bezoekers heen?')
        ->assertSee('1 redirect wijst naar /locatie.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('.weghaaldialoog').matches(':modal')"))->toBeTrue()
        ->and($screen->script(focused()))->toBe((string) $this->home->id);

    $screen->click('.weghaaldialoog button[type="submit"]')
        ->assertSee('Locatie weghalen?')
        ->assertSee('/locatie stuurt permanent door naar / (301). De redirect naar Locatie volgt mee.');

    expect($screen->script(focused()))->toBe('Nee, laten staan');

    $screen->click('.weghaaldialoog button.gevaar')
        ->assertPathIs('/made-cms/pages')
        ->assertSee('Locatie is weggehaald. Bezoekers van /locatie gaan nu naar Home.');

    visit('/locatie')->assertPathIs('/');
    visit('/locatie-oud')->assertPathIs('/');
});

it('closes the dialog with Escape and keeps the page', function (): void {
    $screen = visit('/made-cms/pages/'.$this->location->id.'?delete=ask#made-cms-weghalen-dialoog')->resize(1280, 800);

    $screen->assertSee('Waar moeten bezoekers heen?')
        ->keys('.weghaaldialoog', 'Escape')
        ->assertPathIs('/made-cms/pages/'.$this->location->id)
        ->assertDontSee('Waar moeten bezoekers heen?')
        ->assertNoJavaScriptErrors();

    expect(Page::query()->find($this->location->id))->not->toBeNull();
});
