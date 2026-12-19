<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    servePages();

    Page::factory()->published()->at('/')->create(['title' => 'Home', 'slug' => '']);
    $this->contact = Page::factory()->published()->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
    $this->joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
    $this->door = NotFoundPath::factory()->at('/contact.html')->create();
    AddressHit::factory()->at('/contact.html')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Google)->hits(9)->create();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
});

it('sends a dead door on with the proposal, after which the old address forwards', function (): void {
    $screen = visit('/made-cms/redirects')->resize(1280, 1400);

    $screen->assertSee('Bezoekers die een dichte deur vonden')
        ->assertSee('Het CMS stelt dit voor omdat deze pagina dezelfde naam heeft.');

    expect($screen->script("() => [document.getElementById('made-cms-redirect-naar').value, document.querySelector('[data-fill-group]').hidden]"))->toBe(['/contact', false]);

    $screen->click('[data-fill][data-value="/"]');

    expect($screen->script("() => document.getElementById('made-cms-redirect-naar').value"))->toBe('/');

    $screen->click('[data-fill][data-value="/contact"]')
        ->click('#made-cms-afwerken button[type="submit"]:not([form])')
        ->assertSee('/contact.html stuurt nu door naar /contact, permanent.')
        ->assertSee('Geen dichte deuren')
        ->assertNoJavaScriptErrors();

    visit('/contact.html')->assertPathIs('/contact');
});

it('makes a redirect by hand, says what it refuses under the field, and shows the field of the chosen destination', function (): void {
    $screen = visit('/made-cms/redirects?new=1#made-cms-afwerken')->resize(1280, 1400);

    expect($screen->script("() => [getComputedStyle(document.querySelector('.redirectnaar-adres')).display, getComputedStyle(document.querySelector('.redirecteinde')).display]"))->toBe(['none', 'none']);

    $screen->click('.segment:nth-of-type(2)')->click('.redirecttype .keuzekaart:nth-of-type(2)');

    expect($screen->script("() => [getComputedStyle(document.querySelector('.redirectnaar-pagina')).display, getComputedStyle(document.querySelector('.redirecteinde')).display]"))->toBe(['none', 'flex']);

    $screen->type('#made-cms-redirect-van', '/contact')
        ->type('#made-cms-redirect-adres', 'https://www.nttb.nl')
        ->click('#made-cms-afwerken form.formulier button[type="submit"]')
        ->assertSee('/contact is een pagina van je site.');

    $screen->clear('#made-cms-redirect-van')
        ->type('#made-cms-redirect-van', '/bond')
        ->click('#made-cms-afwerken form.formulier button[type="submit"]')
        ->assertSee('/bond stuurt nu door naar https://www.nttb.nl. Werkt direct.')
        ->assertNoJavaScriptErrors();

    expect(Redirect::query()->sole()->route?->path)->toBe('/bond');
});

it('fixes a chain, so it points straight at the end', function (): void {
    Redirect::factory()->at('/lid-worden-oud')->toPage($this->joining)->create();
    $chain = Redirect::factory()->at('/inschrijven')->toUrl('/lid-worden-oud')->create();

    visit('/made-cms/redirects?filter=chains')->resize(1280, 1400)
        ->assertSee('Twee sprongen waar één genoeg is')
        ->click('#made-cms-afwerken form.metapaneel-voet button[type="submit"]')
        ->assertSee('/inschrijven wijst nu direct naar /lid-worden.')
        ->assertNoJavaScriptErrors();

    expect($chain->refresh()->link?->page_id)->toBe($this->joining->id);
});

it('folds away the dead doors only bots tried, opens one when asked, and ignores it', function (): void {
    NotFoundPath::factory()->at('/oude-feed')->create();
    AddressHit::factory()->at('/oude-feed')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Bot)->hits(31)->create();

    $screen = visit('/made-cms/redirects')->resize(1280, 1400);
    $state = "() => [document.querySelector('details.deurenbots').open, document.querySelector('.deurenbots .deurrij').checkVisibility()]";

    $screen->assertSee('1 adres waar alleen bots kwamen')->assertSee('1 adres zonder redirect');

    expect($screen->script($state))->toBe([false, false]);

    $screen->click('details.deurenbots > summary');

    expect($screen->script($state))->toBe([true, true]);

    $screen->click('.deurenbots a.deurrij')
        ->assertSee('Geen mens en geen Google kwam hier.');

    expect($screen->script("() => document.getElementById('made-cms-redirect-kop').textContent.trim()"))->toBe('/oude-feed')
        ->and($screen->script($state))->toBe([true, true]);

    $screen->click('button[form="made-cms-redirect-negeren"]')
        ->assertSee('/oude-feed genegeerd. Je vindt het onder Genegeerde adressen.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('details.deurenbots')"))->toBeNull();
});

it('fits the width of a phone and reads in the dark', function (): void {
    Redirect::factory()->at('/inschrijven')->toUrl('https://www.nttb.nl/een-heel-lang-adres-van-de-bond-dat-niet-past')->create();
    NotFoundPath::factory()->at('/een-heel-lang-adres-dat-alleen-bots-probeerden/met/nog-meer/delen.php')->create();

    $screen = visit('/made-cms/redirects')->inDarkMode()->resize(375, 812);

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $screen->click('details.deurenbots > summary');

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $screen->assertSee('/contact.html')->assertNoJavaScriptErrors();
});
