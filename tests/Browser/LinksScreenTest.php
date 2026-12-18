<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'http://localhost', 'app.name' => 'Voorbeeldclub']);

    $this->gone = address('https://example.org/een-heel-lang-adres-van-een-site-die-niet-meer-bestaat', LinkCheckStatus::Broken, LinkProblem::Dns);
    $this->club = address('https://example.org/club');
    $joining = Page::factory()->published()->atPosition(9)->at('/lid-worden')->create(['title' => 'Lid worden']);

    $this->teams = pageLinking('Teams', [heroTo($this->gone, 'a', 'De uitslagen'), heroTo($this->club, 'b', 'hier')]);
    $this->agenda = pageLinking('Agenda', [heroTo($this->club, 'c', 'De club', ['rel' => ['nofollow']]), heroTo(Link::factory()->toPage($joining)->create(), 'd')]);

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
});

it('opens at what is broken, filters, and changes how a link opens everywhere', function (): void {
    $screen = visit('/made-cms/links')->resize(1280, 1400);

    $screen->assertSeeIn('.linkpaneel-stand', 'Gebroken: domein bestaat niet meer')
        ->assertDontSeeIn('.linklijst', 'example.org/club')
        ->click('.paginafilters button[value="external"]')
        ->assertQueryStringHas('filter', 'external')
        ->assertSeeIn('.linkpaneel-naam', 'example.org/club')
        ->assertSeeIn('.linkplekken', 'Linktekst zegt niets')
        ->assertSeeIn('.linkplekken', 'Kiest zelf: met nofollow');

    $screen->check('.linkopties input[value="sponsored"]')
        ->click('.linkopties button[type="submit"]')
        ->assertSeeIn('.linkpaneel', 'Opgeslagen. Zo opent de link nu op elke plek die niet zelf kiest.')
        ->assertSeeIn('.bestemmingrij.open', 'sponsored')
        ->assertQueryStringHas('filter', 'external')
        ->assertNoJavaScriptErrors();

    expect($this->club->refresh()->sponsored)->toBeTrue();
});

it('says what it did inside a line of its own in the dark, where the border colour is the colour of the card', function (): void {
    $screen = visit('/made-cms/links?filter=external')->inDarkMode()->resize(1280, 1400);

    $screen->click('.linkopties button[type="submit"]')
        ->assertSeeIn('.linkpaneel .melding', 'Opgeslagen.');

    expect($screen->script("() => [getComputedStyle(document.querySelector('.linkpaneel .melding')).borderTopColor, getComputedStyle(document.querySelector('.linkpaneel')).backgroundColor]"))
        ->sequence(
            fn ($line) => $line->not->toBe('rgb(27, 61, 54)'),
            fn ($card) => $card->toBe('rgb(27, 61, 54)'),
        );
});

it('opens the links of a page with the keyboard, on its own row, and leads from a link to its destination', function (): void {
    $screen = visit('/made-cms/links?filter=all')->resize(1280, 1400);

    $screen->click('.linkweergave-keuze:nth-of-type(2)')
        ->assertQueryStringHas('view', 'pages')
        ->assertAttribute("#made-cms-pagina-{$this->teams->id} .linkpagina-kop", 'aria-expanded', 'false');

    $screen->keys("#made-cms-pagina-{$this->teams->id} .linkpagina-kop", 'Enter');

    $screen->assertAttribute("#made-cms-pagina-{$this->teams->id} .linkpagina-kop", 'aria-expanded', 'true')
        ->assertSeeIn("#made-cms-pagina-{$this->teams->id}", 'De uitslagen')
        ->assertSeeIn("#made-cms-pagina-{$this->teams->id}", 'Gebroken: domein bestaat niet meer')
        ->assertDontSeeIn("#made-cms-pagina-{$this->agenda->id}", 'De club');

    expect($screen->script('() => location.hash'))->toBe("#made-cms-pagina-{$this->teams->id}");

    $screen->click("#made-cms-pagina-{$this->teams->id} .paginalink:nth-of-type(1) .paginalink-doel")
        ->assertQueryStringHas('link', (string) $this->gone->id)
        ->assertSeeIn('.linkpaneel-stand', 'Gebroken: domein bestaat niet meer')
        ->assertNoJavaScriptErrors();
});

it('replaces a broken link from its page for every page at once, and says why it refuses a destination', function (): void {
    $screen = visit("/made-cms/links?view=pages&page={$this->teams->id}")->resize(1280, 1400);

    $screen->click("#made-cms-pagina-{$this->teams->id} .paginalink:nth-of-type(1) a.actie")
        ->assertQueryStringHas('link', (string) $this->gone->id)
        ->assertAttribute('#made-cms-vervang', 'open', '')
        ->assertValue('#made-cms-vervang-adres', 'https://example.org/een-heel-lang-adres-van-een-site-die-niet-meer-bestaat');

    expect($screen->script('() => location.hash'))->toBe('#made-cms-vervang');

    $screen->clear('#made-cms-vervang-adres')
        ->type('#made-cms-vervang-adres', '#uitslagen')
        ->click('#made-cms-vervang button[type="submit"]')
        ->assertSeeIn('#made-cms-vervang', 'Een anker alleen kan niet')
        ->assertAttribute('#made-cms-vervang', 'open', '');

    $screen->click('#made-cms-vervang .segment:nth-of-type(1)')
        ->assertVisible('#made-cms-vervang-pagina')
        ->assertMissing('#made-cms-vervang-adres')
        ->select('#made-cms-vervang-pagina', (string) Page::query()->where('title', 'Lid worden')->value('id'))
        ->click('#made-cms-vervang button[type="submit"]')
        ->assertSeeIn('.linkpaneel-naam', 'Lid worden')
        ->assertSeeIn('.linkpaneel', 'Vervangen: de link op 1 pagina gaat nu hierheen.')
        ->assertNoJavaScriptErrors();

    expect($this->teams->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => Link::query()->where('page_id', Page::query()->where('title', 'Lid worden')->value('id'))->value('id')]);
});

it('fits the width of a phone and reads in the dark', function (string $query): void {
    $screen = visit('/made-cms/links'.str_replace('{page}', (string) $this->teams->id, $query))->inDarkMode()->resize(375, 812);

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($screen->script('() => getComputedStyle(document.documentElement).colorScheme'))->toBe('dark');

    $screen->assertSee('een-heel-lang-adres')->assertNoJavaScriptErrors();

    // The words of a row keep the width of the row: the labels go below them, not beside them.
    expect($screen->script("() => Math.min(...[...document.querySelectorAll('.bestemmingrij .metarij-tekst, .paginalink .metarij-tekst')].map((words) => words.getBoundingClientRect().width))"))->toBeGreaterThan(180);
})->with([
    'per destination' => '?filter=broken',
    'per page' => '?view=pages&page={page}',
]);
