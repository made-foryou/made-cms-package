<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.name' => 'Made CMS Workbench', 'app.url' => 'http://127.0.0.1:8000', 'app.timezone' => 'Europe/Amsterdam']);
    useWorkbenchSite();
    $this->overview = Page::factory()->published()->at('/nieuws')
        ->withStrips([storedStrip('tekst', ['kop' => 'Wat er speelt'], id: 'inleiding')])
        ->create(['title' => 'Nieuws', 'slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);
});

/**
 * A live article of the workbench under the overview page, that appeared a number of days before 9 December.
 */
function workbenchArticle(Page $overview, string $slug, string $title, int $daysAgo, ?string $summary = null): Page
{
    return Page::factory()->article($overview)->published()->at('/nieuws/'.$slug)
        ->datedAt(CarbonImmutable::parse('2026-12-09 09:00:00')->subDays($daysAgo))
        ->create(['title' => $title, 'slug' => $slug, 'summary' => $summary]);
}

it('shows the strips of the overview page and below them the articles, newest first', function (): void {
    workbenchArticle($this->overview, 'open-dag', 'De *open* dag', daysAgo: 3, summary: 'Honderd bezoekers speelden mee.');
    workbenchArticle($this->overview, 'kampioen', 'Kampioen', daysAgo: 1);

    $this->get('/nieuws')
        ->assertOk()
        ->assertSeeInOrder(['data-cms-strip="inleiding"', 'Wat er speelt', 'href="/nieuws/kampioen"', 'href="/nieuws/open-dag"'], false)
        ->assertSee('De <em>open</em> dag', false)
        ->assertSeeText('Honderd bezoekers speelden mee.')
        ->assertSee('<time class="nieuws__datum" datetime="2026-12-06T10:00:00+01:00">6 december 2026</time>', false)
        ->assertDontSee('rel="next"', false)
        ->assertDontSeeText('Binnenkort');
});

it('shows what comes soon with its title and moment only, and never a draft', function (): void {
    Page::factory()->article($this->overview)->at('/nieuws/najaarscompetitie')
        ->scheduledAt(CarbonImmutable::parse('2026-12-20 09:00:00'))
        ->withDraft([storedStrip('tekst', ['tekst' => '<p>De tekst van het concept.</p>'])])
        ->create(['title' => 'De najaarscompetitie', 'summary' => 'Een samenvatting die nog geheim is.']);
    Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Nog maar een concept']);

    $this->get('/nieuws')
        ->assertOk()
        ->assertSeeInOrder(['Binnenkort', 'De najaarscompetitie', 'Verschijnt op', '20 december om 10:00'])
        ->assertDontSee('/nieuws/najaarscompetitie', false)
        ->assertDontSeeText('Een samenvatting die nog geheim is.')
        ->assertDontSeeText('De tekst van het concept.')
        ->assertDontSeeText('Nog maar een concept');
});

it('shows the articles three to a page, with a link to the older ones, and answers 404 past the last page', function (): void {
    foreach (range(1, 4) as $daysAgo) {
        workbenchArticle($this->overview, 'bericht-'.$daysAgo, 'Bericht '.$daysAgo, $daysAgo);
    }
    Page::factory()->article($this->overview)->scheduledAt(now()->addWeek())->create(['title' => 'Komt nog']);

    $this->get('/nieuws')
        ->assertOk()
        ->assertSeeInOrder(['Bericht 1', 'Bericht 2', 'Bericht 3'])
        ->assertDontSeeText('Bericht 4')
        ->assertSee('<a href="/nieuws?page=2" rel="next">Oudere berichten</a>', false);

    $this->get('/nieuws?page=2')
        ->assertOk()
        ->assertSeeText('Bericht 4')
        ->assertDontSeeText('Bericht 3')
        ->assertDontSeeText('Komt nog')
        ->assertSee('<a href="/nieuws?page=1" rel="prev">Nieuwere berichten</a>', false);

    $this->get('/nieuws?page=3')->assertNotFound();
});

it('leads from an article back to its overview page while visitors can open that page', function (): void {
    workbenchArticle($this->overview, 'open-dag', 'De open dag', daysAgo: 1);

    $this->get('/nieuws/open-dag')
        ->assertOk()
        ->assertSee('<a href="/nieuws">Nieuws</a>', false);

    $this->overview->update(['status' => 'draft']);

    $this->get('/nieuws/open-dag')
        ->assertOk()
        ->assertDontSee('<a href="/nieuws">', false)
        ->assertSeeText('Nieuws');
});

it('marks the overview page in the main menu on an article', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    workbenchArticle($this->overview, 'open-dag', 'De open dag', daysAgo: 1);

    $this->get('/nieuws/open-dag')
        ->assertOk()
        ->assertSee('aria-current="page" >Nieuws</a>', false)
        ->assertDontSee('aria-current="page" >Over ons</a>', false);
});

it('lists what visitors see in the edit mode of the overview page: its own draft, but the published text of the articles', function (): void {
    $this->overview->update(['draft_strips' => [storedStrip('tekst', ['kop' => 'Een nieuwe inleiding'], id: 'inleiding')]]);
    Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay())
        ->withStrips([storedStrip('tekst', ['tekst' => '<p>De tekst die bezoekers nu lezen.</p>'])])
        ->withDraft([storedStrip('tekst', ['tekst' => '<p>Een nieuwe tekst in het concept.</p>'])])
        ->create(['title' => 'De open dag']);
    Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Nog maar een concept']);

    $this->actingAs(Editor::factory()->withRoles(Role::Admin)->create(), 'made-cms')
        ->get('/nieuws?made-cms=edit')
        ->assertOk()
        ->assertSeeText('Een nieuwe inleiding')
        ->assertSeeText('De tekst die bezoekers nu lezen.')
        ->assertDontSeeText('Een nieuwe tekst in het concept.')
        ->assertDontSeeText('Nog maar een concept');
});

it('shows the newest articles in a strip on the home page', function (): void {
    foreach (range(1, 4) as $daysAgo) {
        workbenchArticle($this->overview, 'bericht-'.$daysAgo, 'Bericht '.$daysAgo, $daysAgo);
    }
    Page::factory()->published()->at('/')->withStrips([storedStrip('laatste-nieuws', ['aantal' => '3'], id: 'nieuws')])->create(['title' => 'Home']);

    $this->get('/')
        ->assertOk()
        ->assertSee('data-cms-strip="nieuws"', false)
        ->assertSeeInOrder(['Laatste nieuws', 'href="/nieuws/bericht-1"', 'href="/nieuws/bericht-2"', 'href="/nieuws/bericht-3"'], false)
        ->assertDontSee('href="/nieuws/bericht-4"', false);
});

it('filters the articles on a category, with a pill for every category that has articles and links that keep it', function (): void {
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Sponsors')->atPosition(2)->create();
    foreach (range(1, 5) as $daysAgo) {
        workbenchArticle($this->overview, 'bericht-'.$daysAgo, 'Bericht '.$daysAgo, $daysAgo)
            ->update(['category_id' => $daysAgo === 2 ? $club->id : $youth->id]);
    }

    $this->get('/nieuws')
        ->assertOk()
        ->assertSee('<nav class="nieuws__filter" aria-label="Filter op categorie">', false)
        ->assertSeeInOrder(['<a href="/nieuws" aria-current="page">Alle</a>', '<a href="/nieuws?categorie=clubnieuws">Clubnieuws</a>', '<a href="/nieuws?categorie=jeugd">Jeugd</a>'], false)
        ->assertDontSeeText('Sponsors');

    $this->get('/nieuws?categorie=jeugd')
        ->assertOk()
        ->assertSee('<a href="/nieuws">Alle</a>', false)
        ->assertSee('<a href="/nieuws?categorie=jeugd" aria-current="page">Jeugd</a>', false)
        ->assertSeeInOrder(['Bericht 1', 'Bericht 3', 'Bericht 4'])
        ->assertDontSeeText('Bericht 2')
        ->assertSee('<a href="/nieuws?categorie=jeugd&amp;page=2" rel="next">Oudere berichten</a>', false);

    $this->get('/nieuws?categorie=jeugd&page=2')
        ->assertOk()
        ->assertSeeText('Bericht 5')
        ->assertDontSeeText('Bericht 4');
});

it('keeps the canonical address and the title of the overview page on a later page and a category', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    foreach (range(1, 4) as $daysAgo) {
        workbenchArticle($this->overview, 'bericht-'.$daysAgo, 'Bericht '.$daysAgo, $daysAgo)->update(['category_id' => $youth->id]);
    }

    foreach (['/nieuws?page=2', '/nieuws?categorie=jeugd', '/nieuws?categorie=jeugd&page=2'] as $address) {
        $this->get($address)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="http://127.0.0.1:8000/nieuws">', false)
            ->assertSee('<title>Nieuws · Made CMS Workbench</title>', false)
            ->assertDontSee('noindex', false);
    }
});

it('names the category of an article, a link to the overview filtered on it', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    workbenchArticle($this->overview, 'jeugdkamp', 'Jeugdkamp', 1)->update(['category_id' => $youth->id]);
    workbenchArticle($this->overview, 'los', 'Los bericht', 2);

    $this->get('/nieuws')
        ->assertOk()
        ->assertSee('<a class="nieuws__categorie" href="/nieuws?categorie=jeugd">Jeugd</a>', false);

    $this->get('/nieuws/jeugdkamp')
        ->assertOk()
        ->assertSee('<a class="nieuws__categorie" href="/nieuws?categorie=jeugd">Jeugd</a>', false);

    $this->get('/nieuws/los')
        ->assertOk()
        ->assertDontSee('class="nieuws__categorie"', false);
});

it('shows no filter without categories', function (): void {
    workbenchArticle($this->overview, 'open-dag', 'De open dag', 1);

    $this->get('/nieuws')
        ->assertOk()
        ->assertDontSee('<nav class="nieuws__filter"', false);
});
