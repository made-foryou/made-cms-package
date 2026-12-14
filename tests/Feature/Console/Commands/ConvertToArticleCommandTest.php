<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00:00'));
    useCollections();
    $this->overview = newsOverview();
});

it('shows what it does to each page, asks once, and makes the pages at the addresses articles', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    $club = Page::factory()->published()->at('/club')->create(['slug' => 'club']);
    $jubilee = Page::factory()->published()->under($club)->at('/club/jubileum')->inOtherMenu('footer')->withTags('Jeugd', 'Feest')
        ->create(['title' => 'Het *jubileum*', 'slug' => 'jubileum', 'in_menu' => true, 'published_at' => CarbonImmutable::parse('2025-11-30 10:00:00')]);
    PageVersion::factory()->for($jubilee)->number(1)->create(['published_at' => CarbonImmutable::parse('2025-03-02 09:15:00')]);
    $draft = Page::factory()->under($this->overview)->at('/nieuws/plannen')->withDraft([storedStrip('hero'), storedStrip('tekst')])
        ->create(['title' => 'Plannen', 'slug' => 'plannen', 'in_menu' => false]);

    $this->artisan('made-cms:convert-to-article', ['addresses' => ['/club/jubileum', 'nieuws/plannen']])
        ->expectsTable(['Pagina', 'Adres', 'Datum', 'Menu’s', 'Tags', 'Let op'], [
            ['Het jubileum', '/club/jubileum → /nieuws/jubileum', '2 maart 2025', 'Hoofdmenu, Footermenu', 'Feest, Jeugd', ''],
            ['Plannen', '/nieuws/plannen', 'bij publiceren', '', '', 'Stroken die een bericht niet heeft blijven staan, maar kunnen er niet meer bij: tekst'],
        ])
        ->expectsConfirmation('Zet je deze 2 pagina’s om naar een bericht?', 'yes')
        ->expectsOutputToContain('Het jubileum is een bericht, op /nieuws/jubileum.')
        ->expectsOutputToContain('Plannen is een bericht, op /nieuws/plannen.')
        ->expectsOutputToContain('2 pagina’s omgezet.')
        ->assertSuccessful();

    expect(Page::query()->findOrFail($jubilee->id)->collection)->toBe('nieuws')
        ->and(Page::query()->findOrFail($draft->id)->collection)->toBe('nieuws')
        ->and(Redirect::query()->count())->toBe(1);
});

it('makes every page right under the overview page an article with --all', function (): void {
    $first = Page::factory()->under($this->overview)->atPosition(0)->at('/nieuws/een')->create(['title' => 'Een', 'slug' => 'een']);
    $second = Page::factory()->under($this->overview)->atPosition(1)->at('/nieuws/twee')->create(['title' => 'Twee', 'slug' => 'twee']);
    $elsewhere = Page::factory()->at('/elders')->create(['slug' => 'elders']);

    $this->artisan('made-cms:convert-to-article', ['--all' => true, '--force' => true])
        ->expectsOutputToContain('2 pagina’s omgezet.')
        ->assertSuccessful();

    expect(Page::query()->findOrFail($first->id)->collection)->toBe('nieuws')
        ->and(Page::query()->findOrFail($second->id)->collection)->toBe('nieuws')
        ->and(Page::query()->findOrFail($elsewhere->id)->collection)->toBeNull();
});

it('converts nothing when the question is answered no, or cannot be asked', function (): void {
    $page = Page::factory()->under($this->overview)->at('/nieuws/een')->create(['slug' => 'een']);

    $this->artisan('made-cms:convert-to-article', ['addresses' => ['/nieuws/een']])
        ->expectsConfirmation('Zet je deze pagina om naar een bericht?', 'no')
        ->expectsOutputToContain('Niets omgezet.')
        ->assertFailed();

    $this->artisan('made-cms:convert-to-article', ['addresses' => ['/nieuws/een'], '--no-interaction' => true])
        ->expectsOutputToContain('Niets omgezet.')
        ->assertFailed();

    expect(Page::query()->findOrFail($page->id)->collection)->toBeNull();
});

it('lists a page it refuses and an address without a page, converts the rest and fails', function (): void {
    $archive = Page::factory()->under($this->overview)->at('/nieuws/archief')->create(['title' => 'Archief', 'slug' => 'archief']);
    Page::factory()->under($archive)->create();
    $taken = Page::factory()->at('/jubileum')->create(['title' => 'Jubileum', 'slug' => 'jubileum']);
    Page::factory()->under($this->overview)->at('/nieuws/jubileum')->create(['slug' => 'jubileum']);
    $page = Page::factory()->under($this->overview)->at('/nieuws/een')->create(['title' => 'Een', 'slug' => 'een']);

    $this->artisan('made-cms:convert-to-article', ['addresses' => ['/', '/nieuws/archief', '/jubileum', '/nergens', '/nieuws', '/nieuws/een'], '--force' => true])
        ->expectsOutputToContain('er staan pagina’s onder, ook verwijderde: verplaats die eerst')
        ->expectsOutputToContain('het adres /nieuws/jubileum is al van een andere pagina')
        ->expectsOutputToContain('geen pagina op dit adres')
        ->expectsOutputToContain('de overzichtspagina van de berichten blijft een pagina')
        ->expectsOutputToContain('Een is een bericht, op /nieuws/een.')
        ->expectsOutputToContain('1 pagina omgezet, 5 niet.')
        ->assertFailed();

    expect(Page::query()->findOrFail($page->id)->collection)->toBe('nieuws')
        ->and(Page::query()->findOrFail($archive->id)->collection)->toBeNull()
        ->and(Page::query()->findOrFail($taken->id)->collection)->toBeNull();
});

it('shows of a page it refuses only its name, its address and why, not what converting would have done', function (): void {
    Page::factory()->published()->at('/')->withTags('Feest')->create(['title' => 'Home', 'slug' => '', 'in_menu' => true]);

    $this->artisan('made-cms:convert-to-article', ['addresses' => ['/']])
        ->expectsTable(['Pagina', 'Adres', 'Datum', 'Menu’s', 'Tags', 'Let op'], [
            ['Home', '/', '', '', '', 'de homepage blijft een pagina'],
        ])
        ->assertFailed();
});

it('asks nothing when no page can become an article', function (): void {
    $this->artisan('made-cms:convert-to-article', ['addresses' => ['/nergens']])
        ->expectsOutputToContain('Geen van deze pagina’s kan een bericht worden.')
        ->assertFailed();
});

it('says when no page lies under the overview page', function (): void {
    $this->artisan('made-cms:convert-to-article', ['--all' => true])
        ->expectsOutputToContain('Onder de overzichtspagina staan geen pagina’s om om te zetten.')
        ->assertSuccessful();
});

it('needs addresses or --all', function (): void {
    $this->artisan('made-cms:convert-to-article')
        ->expectsOutputToContain('Noem de adressen van de pagina’s, of gebruik --all voor elke pagina onder de overzichtspagina.')
        ->assertFailed();
});

it('needs a page that lists the articles', function (): void {
    $this->overview->update(['type' => null]);

    $this->artisan('made-cms:convert-to-article', ['--all' => true])
        ->expectsOutputToContain('Geen pagina heeft het type van de overzichtspagina (nieuwsoverzicht): geef eerst één pagina dat type.')
        ->assertFailed();
});

it('needs a collection', function (): void {
    useCollectionsWith();

    $this->artisan('made-cms:convert-to-article', ['--all' => true])
        ->expectsOutputToContain('De site heeft geen verzameling van berichten.')
        ->assertFailed();
});
