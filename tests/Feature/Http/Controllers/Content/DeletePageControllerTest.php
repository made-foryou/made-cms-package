<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2026-11-06 10:00:00'));
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('deletes the page and offers to restore it', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->delete('made-cms/pages/'.$page->id)->assertRedirect('/made-cms/pages');

    expect(Page::query()->find($page->id))->toBeNull();

    $this->get('made-cms/pages')
        ->assertSee('Over ons is weggehaald. Hij stond nergens, dus er verandert niets voor bezoekers. Tot 6 december kun je hem terughalen.')
        ->assertSee('<div class="bericht" role="status">', false)
        ->assertSee('action="/made-cms/pages/'.$page->id.'/restore"', false);
});

it('sends the visitors of a published page to the destination chosen, and says so', function (): void {
    $editor = Editor::factory()->create();
    $this->actingAs($editor, 'made-cms');
    $home = Page::factory()->published()->at('/')->create(['title' => 'Home', 'slug' => 'home']);
    $page = Page::factory()->published()->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);

    $this->delete('made-cms/pages/'.$page->id, ['destination' => (string) $home->id])->assertRedirect('/made-cms/pages');

    $redirect = Redirect::query()->atPath(PagePath::fromString('/locatie'))->sole();

    expect($redirect->origin)->toBe(RedirectOrigin::Deleted)
        ->and($redirect->created_by)->toBe($editor->id);

    $this->get('made-cms/pages')->assertSee('Locatie is weggehaald. Bezoekers van /locatie gaan nu naar Home. Tot 6 december kun je hem terughalen.');
});

it('says that a published page removed without a destination leaves a dead door', function (): void {
    $page = Page::factory()->published()->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);

    $this->delete('made-cms/pages/'.$page->id, ['destination' => '']);

    expect(Redirect::query()->count())->toBe(0);

    $this->get('made-cms/pages')->assertSee('Locatie is weggehaald. Wie /locatie nog gebruikt, krijgt een dichte deur. Tot 6 december kun je hem terughalen.');
});

it('refuses a destination visitors cannot open and keeps the page', function (): void {
    $draft = Page::factory()->at('/concept')->create(['slug' => 'concept']);
    $page = Page::factory()->published()->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);
    $step = '/made-cms/pages/'.$page->id.'?delete=confirm&to='.$draft->id;

    $this->from($step)
        ->delete('made-cms/pages/'.$page->id, ['destination' => (string) $draft->id])
        ->assertRedirect($step)
        ->assertSessionHasErrors(['destination' => 'Bezoekers kunnen die pagina niet openen. Kies een andere.']);

    expect(Page::query()->find($page->id))->not->toBeNull();
});

it('refuses a page with pages under it', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);
    Page::factory()->under($about)->at('/over-ons/team')->create();

    $this->from('/made-cms/pages/'.$about->id)
        ->delete('made-cms/pages/'.$about->id)
        ->assertRedirect('/made-cms/pages/'.$about->id)
        ->assertSessionHasErrors(['delete' => 'Onder deze pagina liggen nog pagina’s. Verplaats of verwijder die eerst.']);

    expect(Page::query()->find($about->id))->not->toBeNull();

    $this->get('made-cms/pages/'.$about->id)->assertSee('Onder deze pagina liggen nog pagina’s.');
});

it('keeps the home page', function (): void {
    $home = Page::factory()->at('/')->create();

    $this->from('/made-cms/pages/'.$home->id)
        ->delete('made-cms/pages/'.$home->id)
        ->assertSessionHasErrors(['delete' => 'De homepagina kan niet weg.']);
});

it('sends a guest to the login page', function (): void {
    auth('made-cms')->logout();
    $page = Page::factory()->at('/over-ons')->create();

    $this->delete('made-cms/pages/'.$page->id)->assertRedirect(route('made-cms-package.login'));

    expect(Page::query()->find($page->id))->not->toBeNull();
});

it('refuses the overview page of a collection while articles hang under it', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

    $this->from('/made-cms/pages/'.$overview->id)
        ->delete('made-cms/pages/'.$overview->id)
        ->assertRedirect('/made-cms/pages/'.$overview->id)
        ->assertSessionHasErrors(['delete' => 'Onder deze pagina staan nog berichten. Zolang die er staan, kan hij niet weg.']);

    expect(Page::query()->find($overview->id))->not->toBeNull();
});
