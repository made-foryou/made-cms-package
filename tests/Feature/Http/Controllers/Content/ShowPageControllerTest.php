<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Data\VersionChanges;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Tag;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

function pageScreen(Page $page): string
{
    return (string) test()->get('made-cms/pages/'.$page->id)->assertOk()->getContent();
}

it('opens a page at its own address', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    expect(route('made-cms-package.pages.show', ['page' => $page], false))->toBe('/made-cms/pages/'.$page->id);
});

it('answers 404 for a page that does not exist or is deleted', function (): void {
    $deleted = Page::factory()->trashed()->create();

    $this->get('made-cms/pages/'.missingId())->assertNotFound();
    $this->get('made-cms/pages/'.$deleted->id)->assertNotFound();
});

it('names the page, its status and its address, and links to the edit shell', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    expect(pageScreen($page))
        ->toContain('<title>Over ons · TTV Merwestad</title>')
        ->toContain('<h1 id="made-cms-titel">Over ons</h1>')
        ->toContain('<span class="status live">Live</span>')
        ->toContain('<a class="adres" href="/over-ons" target="_blank" rel="noopener">localhost/over-ons</a>')
        ->toContain('href="/over-ons" target="_blank" rel="noopener"')
        ->toContain('<a class="knop" href="/made-cms/pages/'.$page->id.'/edit">Bewerken op de site</a>');
});

it('duplicates the page from a form in its head, before the link to the edit shell', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    $html = $this->get('made-cms/pages/'.$page->id)->assertOk()->getContent();

    expect($html)->toContain('<form method="post" action="/made-cms/pages/'.$page->id.'/duplicate">')
        ->toContain('<button type="submit" class="knop stil">Dupliceren</button>')
        ->and(strpos((string) $html, 'Dupliceren</button>'))->toBeLessThan(strpos((string) $html, 'Bewerken op de site</a>'));
});

it('only links to the site for a live page', function (): void {
    $page = Page::factory()->at('/concept')->create();

    expect(pageScreen($page))
        ->toContain('<span class="adres">localhost/concept</span>')
        ->not->toContain('Bekijk op de site');
});

it('shows the basics in a form with the other pages as a parent', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home']);
    $about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $contact = Page::factory()->published()->atPosition(2)->at('/contact')->create(['title' => 'Contact']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

    expect(pageScreen($about))
        ->toContain('action="/made-cms/pages/'.$about->id.'"')
        ->toContain('<input type="hidden" name="_method" value="PUT">')
        ->toContain('value="Over ons"')
        ->toContain('value="over-ons"')
        ->toContain('<option value="" selected>Bovenaan</option>')
        ->toContain('<option value="'.$contact->id.'">Contact</option>')
        ->not->toContain('<option value="'.$home->id.'"')
        ->not->toContain('<option value="'.$team->id.'"')
        ->toContain('Plek 2 van 3 in het hoofdmenu.');
});

it('lets the editor choose the type of the page among the types of the site, an ordinary page first', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'type' => 'team']);

    expect(pageScreen($page))
        ->toContain('Soort pagina')
        ->toContain('<option value="">Gewone pagina</option>')
        ->toContain('<option value="landing">Landing Page</option>')
        ->toContain('<option value="team" selected>Teampagina</option>')
        ->toContain('Bepaalt welke stroken je op de site kunt toevoegen. Stroken die er al staan, blijven staan.');
});

it('chooses an ordinary page for a page without a type', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/jeugd')->create(['title' => 'Jeugd']);

    expect(pageScreen($page))->toContain('<option value="" selected>Gewone pagina</option>');
});

it('keeps a type the site no longer defines as a choice of its own', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'type' => 'vervallen']);

    expect(pageScreen($page))
        ->toContain('<option value="">Gewone pagina</option>')
        ->toContain('<option value="vervallen" selected>vervallen · niet meer gedefinieerd</option>');
});

it('offers no choice of type while the site defines no page types', function (): void {
    $page = Page::factory()->at('/jeugd')->create(['title' => 'Jeugd']);

    expect(pageScreen($page))->not->toContain('name="type"');
});

it('counts the place in the menu among the pages the site shows there', function (): void {
    Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home']);
    Page::factory()->atPosition(1)->at('/jeugd')->create(['title' => 'Jeugd']);
    $about = Page::factory()->published()->atPosition(2)->at('/over-ons')->create(['title' => 'Over ons']);
    Page::factory()->published()->inMenu(false)->atPosition(3)->at('/privacy')->create(['title' => 'Privacy']);

    expect(pageScreen($about))->toContain('Plek 2 van 2 in het hoofdmenu.');
});

it('says where a draft comes in the menu once it is published', function (): void {
    Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home']);
    $youth = Page::factory()->atPosition(1)->at('/jeugd')->create(['title' => 'Jeugd']);
    Page::factory()->atPosition(2)->at('/blog')->create(['title' => 'Blog']);
    Page::factory()->published()->atPosition(3)->at('/over-ons')->create(['title' => 'Over ons']);

    expect(pageScreen($youth))->toContain('Komt op plek 2 van 3 in het hoofdmenu zodra je hem publiceert.');
});

it('names the page above that keeps a page out of the menu of the site', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);
    $team = Page::factory()->published()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);
    $privacy = Page::factory()->published()->inMenu(false)->at('/privacy')->create(['title' => 'Privacy']);
    $cookies = Page::factory()->published()->under($privacy)->at('/privacy/cookies')->create(['title' => 'Cookies']);
    $youth = Page::factory()->under($privacy)->at('/privacy/jeugd')->create(['title' => 'Jeugd']);

    expect(pageScreen($team))->toContain('Komt in het hoofdmenu zodra Over ons erin staat.')
        ->and(pageScreen($cookies))->toContain('Komt in het hoofdmenu zodra Privacy erin staat.')
        ->and(pageScreen($youth))->toContain('Komt in het hoofdmenu zodra Privacy erin staat.');
});

it('explains the switch for a page outside the menu', function (): void {
    $page = Page::factory()->published()->inMenu(false)->at('/privacy')->create(['title' => 'Privacy']);

    expect(pageScreen($page))
        ->toContain('Uit betekent: niet in het hoofdmenu, wel te vinden via het adres.')
        ->not->toContain('Plek ');
});

it('offers the switch for visitors on in the basics of a page visitors see', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    expect(pageScreen($page))
        ->toContain('<label class="schakel-label" for="made-cms-visible">Zichtbaar voor bezoekers</label>')
        ->toContain('Uit betekent: alleen via de directe link, niet in menu, sitemap of Google.')
        ->toContain('id="made-cms-visible" name="visible" value="1" checked aria-describedby');
});

it('names a hidden page hidden, with the switch off and its place in the menu on hold', function (): void {
    Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home']);
    $page = Page::factory()->published()->hidden()->atPosition(1)->at('/privacy')->create(['title' => 'Privacy']);

    expect(pageScreen($page))
        ->toContain('<span class="status">Verborgen</span>')
        ->toContain('id="made-cms-visible" name="visible" value="1" aria-describedby')
        ->toContain('Staat niet in het hoofdmenu zolang hij verborgen is voor bezoekers.')
        ->not->toContain('Plek ')
        ->toContain('href="/privacy" target="_blank" rel="noopener"');
});

it('names a hidden page that was never published a draft', function (): void {
    $page = Page::factory()->hidden()->at('/jeugd')->create(['title' => 'Jeugd']);

    expect(pageScreen($page))->toContain('<span class="status">Concept</span>')
        ->not->toContain('<span class="status">Verborgen</span>');
});

it('names a hidden page among the pages under a page', function (): void {
    $about = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    Page::factory()->published()->hidden()->under($about)->at('/over-ons/archief')->create(['title' => 'Archief']);

    expect(pageScreen($about))->toContain('<span class="status">Verborgen</span>');
});

it('chooses the current parent', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

    expect(pageScreen($team))->toContain('<option value="'.$about->id.'" selected>Over ons</option>');
});

it('keeps the address and the place of the home page out of the form, and the home page itself', function (): void {
    $home = Page::factory()->at('/')->create(['title' => 'Home']);

    expect(pageScreen($home))
        ->not->toContain('name="slug"')
        ->not->toContain('name="parent_id"')
        ->not->toContain('name="visible"')
        ->not->toContain('Weghalen');
});

it('lists the pages under it and links to a new one below it', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

    expect(pageScreen($about))
        ->toContain('href="/made-cms/pages/new?parent='.$about->id.'"')
        ->toContain('/over-ons/team')
        ->toContain('href="/made-cms/pages/'.$team->id.'"');
});

it('keeps a page with pages under it from going, and says how many', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);
    Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

    expect(pageScreen($about))
        ->toContain('Verwijderen kan nog niet: er hangt een pagina onder. Haal die eerst weg of hang hem ergens anders onder.')
        ->toContain('<button type="button" class="knop stil" disabled>Verwijderen</button>')
        ->not->toContain('<input type="hidden" name="_method" value="DELETE">');

    expect((string) $this->get('made-cms/pages/'.$about->id.'?delete=confirm')->getContent())->not->toContain('weghaaldialoog');
});

it('removes a page that was never published and that nothing points at with one confirmation', function (): void {
    $page = Page::factory()->at('/jeugd')->create(['title' => 'Jeugd']);

    expect(pageScreen($page))
        ->toContain('Deze pagina is nooit gepubliceerd en niets wijst ernaar. Verwijderen kan direct; hij blijft 30 dagen terug te halen.')
        ->toContain('href="/made-cms/pages/'.$page->id.'?delete=confirm#made-cms-weghalen-dialoog"')
        ->not->toContain('weghaaldialoog');

    expect((string) $this->get('made-cms/pages/'.$page->id.'?delete=confirm')->getContent())
        ->toContain('<dialog class="weghaaldialoog" id="made-cms-weghalen-dialoog" aria-labelledby="made-cms-weghalen-kop" data-dialog')
        ->toContain('>Jeugd weghalen<')
        ->toContain('Jeugd weghalen?')
        ->toContain('Deze pagina is nooit gepubliceerd en niets wijst ernaar. Er hoeft dus niets doorgestuurd te worden.')
        ->toContain('Jeugd verdwijnt uit Pagina’s. Hij stond nog niet in het menu of de sitemap.')
        ->toContain('30 dagen terug te halen, daarna is hij echt weg.')
        ->toContain('<input type="hidden" name="destination" value="">')
        ->toContain('Ja, weghalen')
        ->toContain('Nee, laten staan')
        ->not->toContain('>Terug<');
});

it('says the plan of a planned page that was never published lapses when it goes', function (): void {
    $page = Page::factory()->scheduledAt(now()->addDay()->toImmutable())->withDraft([storedStrip()])->at('/jeugd')->create(['title' => 'Jeugd']);

    expect(pageScreen($page))
        ->toContain('Deze pagina is nooit gepubliceerd en niets wijst ernaar. Verwijderen kan direct, en de planning vervalt; hij blijft 30 dagen terug te halen.');
});

/**
 * Locatie under Home, linked to from Contact and sent to by one redirect.
 *
 * @return array{Page, Page, Page}
 */
function locationWithReferences(): array
{
    useStripTypes();
    $home = Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => 'home']);
    $location = Page::factory()->published()->under($home)->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);
    $link = Link::factory()->toPage($location)->create();
    $contact = Page::factory()->published()->atPosition(1)->at('/contact')
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $link->id]]], id: 'a')])
        ->create(['title' => 'Contact', 'slug' => 'contact']);
    SyncLinkUsage::run($contact);
    Redirect::factory()->at('/locatie-oud')->create(['link_id' => $link->id]);

    return [$home, $location, $contact];
}

it('asks where the visitors of a page that something points at go, proposing the page above it', function (): void {
    [$home, $location, $contact] = locationWithReferences();

    expect(pageScreen($location))
        ->toContain('Verwijderen kan, maar 1 pagina en 1 redirect wijzen hierheen. We vragen dan waar bezoekers heen moeten en maken die redirect voor je aan. De pagina blijft 30 dagen terug te halen.')
        ->toContain('href="/made-cms/pages/'.$location->id.'?delete=ask#made-cms-weghalen-dialoog"');

    expect((string) $this->get('made-cms/pages/'.$location->id.'?delete=ask')->getContent())
        ->toContain('Locatie weghalen · stap 1 van 2')
        ->toContain('Waar moeten bezoekers heen?')
        ->toContain('1 pagina en 1 redirect wijzen naar /locatie. Wie dat adres straks nog gebruikt, sturen we door naar de plek die je hier kiest. De links op je eigen site passen we meteen aan.')
        ->toContain('<input type="radio" name="to" value="'.$home->id.'" checked autofocus>')
        ->toContain('Home, de pagina erboven')
        ->toContain('Een andere pagina')
        ->toContain('<option value="'.$contact->id.'">Contact · /contact</option>')
        ->not->toContain('<option value="'.$location->id.'"')
        ->toContain('Niet doorsturen')
        ->toContain('<input type="hidden" name="delete" value="confirm">')
        ->toContain('Toch niet');
});

it('asks where the visitors of a published page go, also when nothing on the site points at it', function (): void {
    $page = Page::factory()->published()->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);

    expect(pageScreen($page))->toContain('Verwijderen kan. We vragen dan waar bezoekers van /locatie heen moeten en maken die redirect voor je aan. De pagina blijft 30 dagen terug te halen.');

    expect((string) $this->get('made-cms/pages/'.$page->id.'?delete=ask')->getContent())
        ->toContain('Niets op je site wijst naar /locatie, maar bezoekers en zoekmachines kunnen het adres nog kennen.')
        ->toContain('<input type="radio" name="to" value="none" checked autofocus>');
});

it('says what removing a page does with the destination chosen', function (): void {
    [$home, $location] = locationWithReferences();

    expect((string) $this->get('made-cms/pages/'.$location->id.'?delete=confirm&to='.$home->id)->getContent())
        ->toContain('Locatie weghalen · stap 2 van 2')
        ->toContain('Locatie weghalen?')
        ->toContain('Het oude adres blijft werken: wie er straks nog komt, gaat naar Home.')
        ->toContain('/locatie stuurt permanent door naar / (301).')
        ->toContain('De redirect naar Locatie volgt mee.')
        ->toContain('De link op Contact passen we aan naar Home.')
        ->toContain('De pagina verdwijnt uit menu en sitemap. 30 dagen terug te halen, daarna is hij echt weg.')
        ->toContain('<input type="hidden" name="destination" value="'.$home->id.'">')
        ->toContain('href="/made-cms/pages/'.$location->id.'?delete=ask&amp;to='.$home->id.'#made-cms-weghalen-dialoog"');
});

it('takes another page chosen in the list as the destination', function (): void {
    [, $location, $contact] = locationWithReferences();

    expect((string) $this->get('made-cms/pages/'.$location->id.'?delete=confirm&to=other&page='.$contact->id)->getContent())
        ->toContain('Het oude adres blijft werken: wie er straks nog komt, gaat naar Contact.')
        ->toContain('<input type="hidden" name="destination" value="'.$contact->id.'">');
});

it('says what removing a page does without a destination', function (): void {
    [, $location] = locationWithReferences();

    expect((string) $this->get('made-cms/pages/'.$location->id.'?delete=confirm&to=none')->getContent())
        ->toContain('Je stuurt niet door: wie het oude adres gebruikt, krijgt een dichte deur.')
        ->toContain('/locatie wordt een dichte deur.')
        ->toContain('De redirect naar Locatie wijst dan naar een pagina die weg is.')
        ->toContain('De link op Contact toont dan niets meer.')
        ->toContain('<input type="hidden" name="destination" value="">');
});

it('asks again for a destination it does not offer, and shows nothing for a step it does not know', function (): void {
    [, $location] = locationWithReferences();

    expect((string) $this->get('made-cms/pages/'.$location->id.'?delete=confirm&to='.$location->id)->getContent())
        ->toContain('Waar moeten bezoekers heen?');

    expect((string) $this->get('made-cms/pages/'.$location->id.'?delete=weg')->getContent())->not->toContain('weghaaldialoog');
});

it('offers to hide a page next to deleting it, also when it cannot be deleted', function (): void {
    $about = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    $team = Page::factory()->published()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

    foreach ([$about, $team] as $page) {
        expect(pageScreen($page))
            ->toContain('Liever niet weg? Verberg '.$page->title.' dan: hij blijft bereikbaar via de directe link, maar staat niet meer in het menu, de sitemap of Google.')
            ->toContain('action="/made-cms/pages/'.$page->id.'/visibility"')
            ->toContain('<input type="hidden" name="visible" value="0">')
            ->toContain('<button type="submit" class="knop stil">Verbergen</button>');
    }
});

it('offers to show a hidden page again', function (): void {
    $page = Page::factory()->published()->hidden()->at('/privacy')->create(['title' => 'Privacy']);

    expect(pageScreen($page))
        ->toContain('Privacy is verborgen: alleen bereikbaar via de directe link, niet in het menu, de sitemap of Google.')
        ->toContain('<input type="hidden" name="visible" value="1">')
        ->toContain('<button type="submit" class="knop stil">Weer tonen</button>')
        ->not->toContain('Liever niet weg?');
});

it('marks the page as current in the menu', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    expect(pageScreen($page))->toContain('href="/made-cms/pages/'.$page->id.'" aria-current="page"');
});

it('says once that a new page is ready', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->post('made-cms/pages', ['title' => 'Jeugd', 'parent_id' => (string) $about->id, 'in_menu' => '1']);
    $page = Page::query()->where('title', 'Jeugd')->sole();

    $this->get('made-cms/pages/'.$page->id)
        ->assertSee('Jeugd staat klaar, nog leeg en nog niet zichtbaar.')
        ->assertSee('Hij staat als concept op /over-ons/jeugd, onder Over ons, achteraan in het hoofdmenu.')
        ->assertSee('href="/made-cms/pages/'.$page->id.'/edit">Nu vullen op de site</a>', false)
        ->assertSee('href="/made-cms/pages/'.$page->id.'">Eerst het overzicht</a>', false)
        ->assertSee('href="/made-cms/pages">Later</a>', false);

    expect(pageScreen($page))->not->toContain('staat klaar');
});

it('names the strips a new page of a type starts with when it is ready', function (): void {
    usePageTypes();

    $this->post('made-cms/pages', ['title' => 'Teams', 'type' => 'team', 'in_menu' => '1']);
    $page = Page::query()->where('title', 'Teams')->sole();

    $this->get('made-cms/pages/'.$page->id)
        ->assertSee('Open de pagina op de site: hij begint al met Hero en Kaarten. Vul ze met je tekst en foto’s, en publiceer hem als hij af is.')
        ->assertDontSee('Open de pagina op de site en vul hem met stroken');
});

it('tells how to fill a new page that starts empty', function (): void {
    $this->post('made-cms/pages', ['title' => 'Jeugd', 'in_menu' => '1']);
    $page = Page::query()->where('title', 'Jeugd')->sole();

    $this->get('made-cms/pages/'.$page->id)
        ->assertSee('Open de pagina op de site en vul hem met stroken: tekst, foto’s en knoppen.')
        ->assertDontSee('hij begint al met');
});

it('shows how google sees a page without a title or a description of its own', function (): void {
    $page = Page::factory()->published()->at('/over-ons/team')->create(['title' => 'Ons team']);

    expect(pageScreen($page))
        ->toContain('<h2 id="made-cms-google-kop">Hoe Google hem ziet</h2>')
        ->toContain('<span class="google-adres">localhost › over-ons › team</span>')
        ->toContain('<span class="google-titel" data-meta-preview="title">Ons team · TTV Merwestad</span>')
        ->toContain('<span class="google-tekst leeg" data-meta-preview="description">Google kiest nu zelf een stukje tekst van de pagina, omdat de omschrijving leeg is.</span>')
        ->toContain('name="meta_title" value="" placeholder="Ons team · TTV Merwestad"')
        ->toContain('data-meta-count="title">24 van 60 tekens · standaardtitel</p>')
        ->toContain('<p class="veld-hint veld-teller ontbreekt" id="made-cms-meta_description-teller" data-meta-count="description">Ontbreekt · 0 van 155 tekens</p>')
        ->toContain('id="made-cms-in_sitemap" name="in_sitemap" value="1" checked')
        ->toContain('id="made-cms-indexable" name="indexable" value="1" checked')
        ->toContain('<span class="veld-hint" id="made-cms-in_sitemap-hint">Uit betekent: niet in de sitemap. De pagina blijft bereikbaar en Google vindt hem nog via links.</span>');
});

it('shows the title and the description of its own, and counts them', function (): void {
    $page = Page::factory()->published()->withMeta('Tafeltennis in Dordrecht', 'Van de jeugd tot de eredivisie.')->at('/teams')->create(['title' => 'Onze teams']);

    expect(pageScreen($page))
        ->toContain('<span class="google-titel" data-meta-preview="title">Tafeltennis in Dordrecht</span>')
        ->toContain('<span class="google-tekst" data-meta-preview="description">Van de jeugd tot de eredivisie.</span>')
        ->toContain('name="meta_title" value="Tafeltennis in Dordrecht" placeholder="Onze teams · TTV Merwestad"')
        ->toContain('data-meta-count="title">24 van 60 tekens</p>')
        ->toContain('data-meta-count="description">31 van 155 tekens</p>')
        ->toContain('>Van de jeugd tot de eredivisie.</textarea>');
});

it('says when google cuts a title off', function (): void {
    $page = Page::factory()->withMeta(str_repeat('Tafeltennis ', 6))->at('/teams')->create();

    expect(pageScreen($page))
        ->toContain('<p class="veld-hint veld-teller te-lang" id="made-cms-meta_title-teller" data-meta-count="title">71 van 60 tekens · Google kapt hem af</p>');
});

it('names the home page in google after the site alone', function (): void {
    $home = Page::factory()->published()->at('/')->create(['title' => 'Home']);

    expect(pageScreen($home))
        ->toContain('<span class="google-adres">localhost</span>')
        ->toContain('<span class="google-titel" data-meta-preview="title">TTV Merwestad</span>');
});

it('says that a page google may not show never goes into the sitemap', function (): void {
    $page = Page::factory()->noindex()->outOfSitemap()->at('/bedankt')->create();

    expect(pageScreen($page))
        ->toContain('id="made-cms-in_sitemap" name="in_sitemap" value="1" aria-describedby')
        ->toContain('id="made-cms-indexable" name="indexable" value="1" aria-describedby')
        ->toContain('<span class="veld-hint" id="made-cms-in_sitemap-hint">Een pagina die Google niet mag tonen, komt nooit in de sitemap.</span>');
});

it('says in the google card that a hidden page stays out of google and the sitemap', function (): void {
    $page = Page::factory()->published()->hidden()->at('/privacy')->create();

    expect(pageScreen($page))
        ->toContain('Verborgen voor bezoekers: Google toont hem niet en hij komt niet in de sitemap, wat de schakelaars hieronder ook zeggen.')
        ->toContain('id="made-cms-indexable" name="indexable" value="1" checked aria-describedby');

    $page->hidden = false;
    $page->save();

    expect(pageScreen($page))->not->toContain('Verborgen voor bezoekers:');
});

it('links to the meta overview only for an editor who opens it', function (Role $role, bool $linked): void {
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
    $page = Page::factory()->at('/teams')->create();

    expect(str_contains(pageScreen($page), '<a class="tekstlink klein" href="/made-cms/meta-tags">Alle pagina’s in Meta-overzicht</a>'))->toBe($linked);
})->with([
    'the seo specialist' => [Role::SeoSpecialist, true],
    'an admin' => [Role::Admin, true],
    'the content manager' => [Role::ContentManager, false],
]);

describe('the card "Hoe hij ervoor staat"', function (): void {
    it('lists what the page asks for, the urgent first, with the way to what solves it', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-11-21 12:00:00'));
        $page = Page::factory()->published()->at('/locatie')->withStrips([storedStrip(id: 'a')])
            ->withDraft([storedStrip(id: 'b')])
            ->draftSince(CarbonImmutable::parse('2026-11-14 12:00:00'))
            ->create(['title' => 'Locatie', 'meta_title' => str_repeat('a', 68)]);

        $this->get('made-cms/pages/'.$page->id)
            ->assertOk()
            ->assertSee('<h2 id="made-cms-stand">Hoe hij ervoor staat</h2>', false)
            ->assertSee('<span class="sectienoot">wat aandacht vraagt</span>', false)
            ->assertSeeInOrder([
                '<span class="aandacht-stip high" aria-hidden="true"></span>',
                '<span class="aandacht-titel"><span class="sr-only">Met voorrang: </span>Het concept staat al 7 dagen open</span>',
                '<span class="punt-meta">Bezoekers zien nog de oude tekst.</span>',
                '<a class="tekstlink klein" href="/made-cms/pages/'.$page->id.'/edit">Bekijk en publiceer op de site</a>',
                '<span class="aandacht-titel"><span class="sr-only">Met voorrang: </span>Google-omschrijving ontbreekt</span>',
                '<span class="punt-meta">Google kiest nu zelf een stukje tekst.</span>',
                '<a class="tekstlink klein" href="#made-cms-google">Schrijf hem hieronder</a>',
                '<span class="aandacht-stip medium" aria-hidden="true"></span>',
                '<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>Titel in Google is te lang</span>',
                '<span class="punt-meta">68 tekens; Google kapt af na ongeveer 60.</span>',
                '<a class="tekstlink klein" href="#made-cms-google">Kort hem in hieronder</a>',
                '<h2 id="made-cms-basis">',
            ], false);
    });

    it('asks for a shorter description with the way to the card of Google', function (): void {
        $page = Page::factory()->published()->at('/locatie')->withStrips([storedStrip()])
            ->withMeta('Locatie', str_repeat('a', 171))->create(['title' => 'Locatie']);

        expect(pageScreen($page))->toContain(
            '<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>Google-omschrijving is te lang</span>',
            '<span class="punt-meta">171 tekens; Google kapt af na ongeveer 155.</span>',
            '<a class="tekstlink klein" href="#made-cms-google">Kort hem in hieronder</a>',
        );
    });

    it('names the other pages with the same title in Google, with the way to the card of Google', function (): void {
        $page = Page::factory()->published()->at('/contact')->withStrips([storedStrip()])
            ->withMeta('Contact | TTV Merwestad', 'Bel of mail ons.')->create(['title' => 'Contact']);
        Page::factory()->published()->at('/lid-worden')->withMeta('Contact | TTV Merwestad', 'Word lid.')->create(['title' => 'Lid worden']);
        Page::factory()->published()->at('/over-ons')->withMeta('Contact | TTV Merwestad', 'Over de club.')->create(['title' => 'Over ons']);

        expect(pageScreen($page))->toContain(
            '<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>Titel ook gebruikt door Lid worden en Over ons</span>',
            '<span class="punt-meta">Google houdt de pagina’s dan moeilijk uit elkaar; geef elke pagina een eigen titel.</span>',
            '<a class="tekstlink klein" href="#made-cms-google">Pas hem aan hieronder</a>',
        );
    });

    it('says when the page asks for nothing', function (): void {
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams van de club.')->at('/teams')
            ->withStrips([storedStrip()])
            ->create();

        expect(pageScreen($page))
            ->toContain('<p class="kaart-tekst">Niets vraagt aandacht. Hij staat er goed voor.</p>')
            ->not->toContain('class="aandachtspunten"');
    });

    it('counts the points in the column beside the cards', function (): void {
        $page = Page::factory()->published()->at('/teams')->withStrips([storedStrip()])
            ->create(['meta_title' => str_repeat('a', 68)]);

        expect(pageScreen($page))
            ->toContain('<aside class="paginakort" aria-labelledby="made-cms-kort">')
            ->toContain('<h2 id="made-cms-kort" class="paginakort-label">In het kort</h2>')
            ->toContain('<span class="paginakort-kop"><span class="paginakort-stip" aria-hidden="true"></span>2 dingen vragen aandacht</span>')
            ->toContain('<span class="paginakort-hint">Staan bovenaan onder “Hoe hij ervoor staat”.</span>');
    });

    it('says in the column that one thing asks for attention, or nothing', function (): void {
        $one = Page::factory()->published()->withMeta('Onze teams')->at('/teams')->withStrips([storedStrip()])->create();
        $none = Page::factory()->published()->withMeta('Locatie', 'Waar we spelen.')->at('/locatie')->withStrips([storedStrip()])->create();

        expect(pageScreen($one))->toContain('<span class="paginakort-stip" aria-hidden="true"></span>1 ding vraagt aandacht</span>')
            ->and(pageScreen($none))
            ->toContain('<span class="paginakort-kop">Niets vraagt aandacht</span>')
            ->not->toContain('paginakort-hint');
    });

    it('asks for the alt text of a photo on the page, naming it, with the way to Media that photo chosen', function (): void {
        useStripTypes();
        Storage::fake('public', ['url' => 'https://cdn.example.com']);
        $photo = Media::factory()->create(['name' => 'teamfoto-merwestad-1']);
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['foto' => $photo->id])])
            ->create();
        SyncMediaUsage::run($page);

        expect(pageScreen($page))
            ->toContain('<span class="aandacht-stip medium" aria-hidden="true"></span>')
            ->toContain('<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>Foto zonder alt-tekst</span>')
            ->toContain('<span class="punt-meta">teamfoto-merwestad-1.webp. Google en een schermlezer weten niet wat erop staat.</span>')
            ->toContain('<a class="tekstlink klein" href="/made-cms/media?file='.$photo->id.'">Vul in bij Media</a>');
    });

    it('counts the photos without an alt text and leads to Alt-teksten or Media, whichever the editor opens', function (Role $role, ?string $link): void {
        useStripTypes();
        Storage::fake('public', ['url' => 'https://cdn.example.com']);
        $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
        $first = Media::factory()->create(['name' => 'teamfoto-merwestad-1']);
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['foto' => $first->id]), storedStrip('hero', ['foto' => Media::factory()->create()->id])])
            ->create();
        SyncMediaUsage::run($page);

        $html = pageScreen($page);

        expect($html)
            ->toContain('<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>2 foto’s zonder alt-tekst</span>')
            ->toContain('<span class="punt-meta">teamfoto-merwestad-1.webp en 1 andere. Google en een schermlezer weten niet wat erop staat.</span>')
            ->and($link === null ? ! str_contains($html, 'Vul in bij') : str_contains($html, str_replace(':first', (string) $first->id, $link)))->toBeTrue();
    })->with([
        'the content manager' => [Role::ContentManager, '<a class="tekstlink klein" href="/made-cms/media?without_alt=1">Vul in bij Media</a>'],
        'the owner' => [Role::Owner, null],
        'the seo specialist' => [Role::SeoSpecialist, '<a class="tekstlink klein" href="/made-cms/alt-texts?file=:first#made-cms-afwerken">Vul in bij Alt-teksten</a>'],
    ]);

    it('says a link on the page is broken, which, why and where, with the way to Links or else its strip', function (Role $role, ?string $link): void {
        useStripTypes();
        $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['kop' => 'Competitie'], id: 'c')])
            ->create();
        LinkUsage::factory()->create([
            'page_id' => $page->id,
            'strip_id' => 'c',
            'link_id' => Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::NotFound, status: 404, failures: 1)
                ->create(['url' => '/competitie-2024', 'target_key' => LinkTarget::from(['url' => '/competitie-2024'])?->key()])->id,
        ]);

        $html = pageScreen($page);

        expect($html)
            ->toContain('<span class="aandacht-stip high" aria-hidden="true"></span>')
            ->toContain('<span class="aandacht-titel"><span class="sr-only">Met voorrang: </span>Eén link is gebroken</span>')
            ->toContain('<span class="punt-meta">/competitie-2024 bestaat niet meer, in de strook Competitie.</span>')
            ->and($link === null ? ! str_contains($html, 'Bekijk in Links') && ! str_contains($html, 'Bewerk de strook') : str_contains($html, str_replace(':page', (string) $page->id, $link)))->toBeTrue();
    })->with([
        'the seo specialist' => [Role::SeoSpecialist, '<a class="tekstlink klein" href="/made-cms/links?view=pages&amp;page=:page#made-cms-pagina-:page">Bekijk in Links</a>'],
        'the owner' => [Role::Owner, '<a class="tekstlink klein" href="/made-cms/pages/:page/edit?strip=c">Bewerk de strook</a>'],
    ]);

    it('says how many links are broken and in which strips', function (): void {
        useStripTypes();
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['kop' => 'Competitie'], id: 'c'), storedStrip('hero', ['kop' => 'Teams'], id: 't')])
            ->create();
        $forum = Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::Dns, failures: 2)
            ->create(['url' => 'https://oud-forum.example', 'target_key' => LinkTarget::from(['url' => 'https://oud-forum.example'])?->key()]);
        LinkUsage::factory()->create(['page_id' => $page->id, 'strip_id' => 'c', 'link_id' => $forum->id]);
        LinkUsage::factory()->create(['page_id' => $page->id, 'strip_id' => 't', 'link_id' => Link::factory()->toPage(Page::factory()->trashed()->create(['title' => 'Jeugd']))->create()->id]);

        expect(pageScreen($page))
            ->toContain('<span class="sr-only">Met voorrang: </span>2 links zijn gebroken</span>')
            ->toContain('<span class="punt-meta">Het domein van https://oud-forum.example bestaat niet meer, en 1 andere, in de stroken Competitie en Teams.</span>');
    });

    it('asks for one h1, naming the strips, with the way to the overview Koppen only for an editor who chooses levels', function (Role $role, bool $linked): void {
        app()->instance(StripTypes::class, new StripTypes([
            new InlineStripType('hero', [Heading::make('kop')->tag('h1')], 'Hero'),
            new InlineStripType('tekst-foto', [Heading::make('kop')], 'Tekst met foto'),
        ]));
        $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['kop' => 'Welkom']), storedStrip('tekst-foto', ['kop' => ['text' => 'Over de club', 'tag' => 'h1']])])
            ->create();

        $html = pageScreen($page);

        expect($html)
            ->toContain('<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>2 keer een H1 in de stroken</span>')
            ->toContain('<span class="punt-meta">In Hero en Tekst met foto. Eén per pagina is genoeg; maak de andere een H2.</span>')
            ->and(str_contains($html, '<a class="tekstlink klein" href="/made-cms/pages/'.$page->id.'/edit?view=headings">Bekijk de koppen op de site</a>'))->toBe($linked);
    })->with([
        'the seo specialist' => [Role::SeoSpecialist, true],
        'the admin' => [Role::Admin, true],
        'the content manager' => [Role::ContentManager, false],
        'the owner' => [Role::Owner, false],
    ]);

    it('names three strips with an h1 and counts the rest', function (): void {
        app()->instance(StripTypes::class, new StripTypes(array_map(
            static fn (string $label): InlineStripType => new InlineStripType(Str::slug($label), [Heading::make('kop')->tag('h1')], $label),
            ['Hero', 'Intro', 'Teams', 'Locatie', 'Contact'],
        )));
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips(array_map(static fn (string $type): array => storedStrip($type, ['kop' => ucfirst($type)]), ['hero', 'intro', 'teams', 'locatie', 'contact']))
            ->create();

        expect(pageScreen($page))
            ->toContain('5 keer een H1 in de stroken</span>')
            ->toContain('<span class="punt-meta">In Hero, Intro, Teams en 2 andere. Eén per pagina is genoeg; maak de andere een H2.</span>');
    });

    it('says in the column that an empty page that was never published is still empty', function (): void {
        $page = Page::factory()->at('/jeugd')->create(['title' => 'Jeugd']);

        expect(pageScreen($page))
            ->toContain('<span class="aandacht-titel"><span class="sr-only">Binnenkort: </span>Nog leeg</span>')
            ->toContain('<a class="tekstlink klein" href="/made-cms/pages/'.$page->id.'/edit">Vul hem op de site</a>')
            ->toContain('<span class="paginakort-stip" aria-hidden="true"></span>Nog leeg</span>')
            ->toContain('<span class="paginakort-hint">Vul hem op de site en publiceer hem.</span>');
    });
});

describe('the card "Hoe je link gedeeld wordt"', function (): void {
    beforeEach(function (): void {
        Storage::fake('public', ['url' => 'http://localhost/storage']);
    });

    /**
     * The texts of the notices of the card, as one line each.
     *
     * @return list<string>
     */
    function shareNotices(string $html): array
    {
        $start = strpos($html, 'data-slot="share-notices"');
        $part = $start === false ? '' : substr($html, $start, (int) strpos($html, 'class="deelvoet"', $start) - $start);
        preg_match_all('/<span class="melding-tekst">(.*?)<\/span>\s*<\/div>/s', $part, $matches);

        return array_map(static fn (string $text): string => trim((string) preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($text)))), $matches[1]);
    }

    it('comes right after the card of google, with the shared link as an app shows it', function (): void {
        $media = Media::factory()->in(MediaFolder::factory()->create(['name' => 'Clubleven']))->withAlt('Leden aan de tafels')
            ->create(['name' => 'clubavond', 'width' => 1200, 'height' => 630, 'size' => 184_000]);
        $page = Page::factory()->published()->withMeta(null, 'Wie we zijn.')->withShareImage($media)->at('/over-ons')->create(['title' => 'Over ons']);

        $html = pageScreen($page);

        expect(strpos($html, 'id="made-cms-share"'))->toBeGreaterThan((int) strpos($html, 'id="made-cms-google"'))
            ->and($html)->toContain('<h2 id="made-cms-share-kop">Hoe je link gedeeld wordt</h2>')
            ->toContain('action="/made-cms/pages/'.$page->id.'/share-image"')
            ->toContain('<input type="hidden" name="share_image" value="'.$media->id.'" data-slot="share-value">')
            ->toContain('<img src="http://localhost/storage/'.$media->thumb_path.'" alt="" data-slot="share-preview-image">')
            ->toContain('<span class="deellink-domein">localhost</span>')
            ->toContain('<span class="deellink-titel" data-slot="share-title">Over ons · TTV Merwestad</span>')
            ->toContain('<span class="deellink-omschrijving" data-slot="share-description">Wie we zijn.</span>')
            ->toContain('<span class="deelveld-naam" data-slot="share-name">clubavond.webp</span>')
            ->toContain('<span class="sectienoot" data-slot="share-meta">1200 × 630 · 184 kB · uit map Clubleven</span>')
            ->toContain('data-slot="share-alt-text">Alt: Leden aan de tafels</span>')
            ->toContain('href="#made-cms-google">Hoe Google hem ziet</a>')
            ->not->toContain('Delen werkt ook als Google deze pagina niet toont')
            ->and(shareNotices($html))->toBe([]);
    });

    it('says the page uses the default image of the site, or that a link shows no image at all', function (?string $default, string $notice): void {
        config(['made-cms-package.meta.share_image' => $default]);
        $page = Page::factory()->at('/over-ons')->create();

        $html = pageScreen($page);

        expect(shareNotices($html))->toBe([$notice])
            ->and($html)->toContain('<input type="hidden" name="share_image" value="" data-slot="share-value">')
            ->toContain('data-slot="share-empty">');
    })->with([
        'a default' => ['/images/deel.jpg', 'Deze pagina gebruikt de standaardafbeelding van de site. Kies een eigen afbeelding om dat te veranderen.'],
        'none' => [null, 'Deze pagina heeft geen afbeelding en de site heeft geen standaardafbeelding. In een gedeelde link staan dan alleen de titel en de omschrijving, zonder plaatje. Kies een afbeelding om dat te veranderen.'],
    ]);

    it('warns about a small photo, another shape and a missing alt text, without stopping a save', function (int $width, int $height, ?string $alt, array $notices): void {
        $media = Media::factory()->create(['width' => $width, 'height' => $height, 'alt' => $alt]);
        $page = Page::factory()->withShareImage($media)->at('/over-ons')->create();

        expect(shareNotices(pageScreen($page)))->toBe($notices);
    })->with([
        'small' => [480, 252, 'Toernooi', ['Deze afbeelding is klein. Hij is 480 × 252 px; aanbevolen is 1200 × 630. Onder ± 600 px breed wordt hij vaak klein of niet getoond. Opslaan kan gewoon.']],
        'three by two' => [1600, 1067, 'Training', ['Hij wordt bijgesneden. In een gedeelde link krijgt de afbeelding de verhouding 1,91 : 1, dus boven en onder valt samen ± 21% weg (gedimd in het kleine beeld). Met Bijsnijden kies je zelf wat blijft. Opslaan kan gewoon.']],
        'without an alt text' => [1200, 630, null, ['Alt-tekst ontbreekt. Vul die in Media in, dan geldt hij overal. Alt-tekst invullen →']],
    ]);

    it('asks no alt text of a share image left without one on purpose', function (): void {
        $media = Media::factory()->decorative()->create(['width' => 1200, 'height' => 630]);
        $page = Page::factory()->withShareImage($media)->at('/over-ons')->create();

        $html = pageScreen($page);

        expect(shareNotices($html))->toBe([])
            ->and($html)->toContain('data-slot="share-alt" data-alt="set"')
            ->toContain('data-slot="share-alt-text">Alt: decoratief</span>');
    });

    it('says why a file the page holds is not shared', function (): void {
        $media = Media::factory()->create(['mime' => 'image/svg+xml']);
        $page = Page::factory()->withShareImage($media)->at('/over-ons')->create();

        expect(shareNotices(pageScreen($page)))
            ->toBe(['Deze afbeelding wordt niet gedeeld. Apps tonen geen svg bij een gedeelde link. Kies een foto, bijvoorbeeld jpg, png of webp.']);
    });

    it('says that sharing works for a page google may not show', function (): void {
        $page = Page::factory()->noindex()->at('/bedankt')->create();

        expect(pageScreen($page))->toContain('Delen werkt ook als Google deze pagina niet toont. De schakelaar bij Hoe Google hem ziet gaat alleen over zoekresultaten.');
    });

    it('says once that it is saved, after saving', function (): void {
        $media = Media::factory()->create();
        $page = Page::factory()->at('/over-ons')->create();

        $this->put('made-cms/pages/'.$page->id.'/share-image', ['share_image' => (string) $media->id]);

        expect(pageScreen($page))->toContain('data-saved-stand')
            ->toContain('Een link die je nu deelt, toont deze afbeelding. Apps onthouden de oude soms nog even.')
            ->and(pageScreen($page))->not->toContain('data-saved-stand');
    });

    it('shows a refusal at the card, with the image the page still has', function (): void {
        $kept = Media::factory()->create(['name' => 'clubavond']);
        $page = Page::factory()->withShareImage($kept)->at('/over-ons')->create();

        $this->from('/made-cms/pages/'.$page->id)->put('made-cms/pages/'.$page->id.'/share-image', ['share_image' => (string) Media::factory()->document()->create()->id]);

        expect(pageScreen($page))->toContain('<div class="melding alarm" role="alert">')
            ->toContain('<strong>Opslaan is niet gelukt.</strong> Dit bestand is geen afbeelding. Kies een foto. De afbeelding van deze pagina is niet veranderd.')
            ->toContain('name="share_image" value="'.$kept->id.'"');
    });

    it('leads a missing alt text to Alt-teksten or Media, and moves files in the crop step only for an editor who opens Media', function (Role $role, ?string $link, string $notice, bool $folder): void {
        $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
        $media = Media::factory()->create(['width' => 1200, 'height' => 630]);
        $page = Page::factory()->withShareImage($media)->at('/over-ons')->create();

        $html = pageScreen($page);

        expect(shareNotices($html))->toBe(['Alt-tekst ontbreekt. '.$notice.($link === null ? '' : ' Alt-tekst invullen →')])
            ->and($link === null || str_contains($html, 'href="'.str_replace(':media', (string) $media->id, $link).'"'))->toBeTrue()
            ->and(str_contains($html, 'data-slot="crop-folder"'))->toBe($folder);
    })->with([
        'the content manager' => [Role::ContentManager, '/made-cms/media?file=:media', 'Vul die in Media in, dan geldt hij overal.', true],
        'the owner' => [Role::Owner, null, 'Vul die in bij Bijsnijden, dan geldt hij overal.', false],
        'the seo specialist' => [Role::SeoSpecialist, '/made-cms/alt-texts?file=:media#made-cms-afwerken', 'Vul die in bij Alt-teksten, dan geldt hij overal.', false],
    ]);

    it('brings the picker, the crop step and their scripts along once', function (): void {
        $html = pageScreen(Page::factory()->at('/over-ons')->create());

        expect(substr_count($html, 'data-media-picker'))->toBe(1)
            ->and(substr_count($html, 'data-media-crop'))->toBe(1)
            ->and($html)->toMatch('#launcher/upload\.js\?v=\w+".*launcher/crop\.js\?v=\w+".*launcher/media\.js\?v=\w+".*launcher/share\.js\?v=\w+"#s');
    });
});

describe('the card "Wat erop staat"', function (): void {
    beforeEach(function (): void {
        useStripTypes();
    });

    it('lists the strips of the working copy with their summary and fields, each with a way into the edit shell', function (): void {
        $page = Page::factory()->published()->at('/teams')
            ->withStrips([storedStrip('hero', id: 'a')])
            ->withDraft([storedStrip('hero', ['kop' => 'Onze teams'], id: 'a'), storedStrip('cards', ['kaarten' => [['titel' => 'Heren 1']]], id: 'b')])
            ->create();
        $edit = '/made-cms/pages/'.$page->id.'/edit';

        expect(pageScreen($page))
            ->toContain('<h2 id="made-cms-inhoud">Wat erop staat</h2>')
            ->toContain('<a class="tekstlink klein" href="'.$edit.'">Bewerken op de site <span aria-hidden="true">→</span></a>')
            ->toContain('<span class="strook-naam">Hero</span>')
            ->toContain('<span class="strook-samenvatting">Onze teams</span>')
            ->toContain('<span class="strook-velden">7 velden</span>')
            ->toContain('<a class="actie klein" href="'.$edit.'?strip=a" aria-label="Hero bewerken op de site">Bewerken</a>')
            ->toContain('<span class="strook-samenvatting">Heren 1</span>')
            ->toContain('<span class="strook-velden">1 veld</span>')
            ->toContain('href="'.$edit.'?strip=b" aria-label="Kaarten bewerken op de site"')
            ->toContain('Teksten, foto’s en knoppen pas je aan op de site zelf');
    });

    it('marks a hidden strip, and keeps a strip whose type left the catalogue out of the edit shell', function (): void {
        $page = Page::factory()->at('/teams')
            ->withDraft([storedStrip('cards', visible: false, id: 'a'), storedStrip('weg', id: 'c')])
            ->create();

        expect(pageScreen($page))
            ->toContain('<span class="strook-samenvatting">Nog leeg</span>')
            ->toContain('<span class="status">Verborgen</span>')
            ->toContain('<span class="strook-naam">weg</span>')
            ->toContain('<span class="strook-samenvatting">Inhoud bewaard · type bestaat niet meer</span>')
            ->not->toContain('?strip=c');
    });

    it('says a page without strips gets them on the site', function (): void {
        $page = Page::factory()->at('/teams')->create();

        expect(pageScreen($page))
            ->toContain('Er staan nog geen stroken op. Die voeg je toe op de site zelf.')
            ->not->toContain('class="strook-naam"');
    });
});

describe('the column "In het kort"', function (): void {
    beforeEach(function (): void {
        useStripTypes();
        $this->travelTo(CarbonImmutable::parse('2026-11-23 14:00:00'));
    });

    it('says when a live page was published and changed last, and by whom', function (): void {
        $editor = Editor::factory()->create(['name' => 'Menno']);
        $page = Page::factory()->published()->at('/teams')->create([
            'published_at' => CarbonImmutable::parse('2024-03-12 10:00:00'),
            'updated_at' => CarbonImmutable::parse('2026-10-20 10:00:00'),
            'updated_by' => $editor->id,
        ]);

        expect(pageScreen($page))
            ->toContain('<p class="paginakort-regel">Gepubliceerd 12 maart 2024, laatst gewijzigd 20 oktober door Menno.</p>');
    });

    it('says a hidden page is out of the menu and the sitemap, without a name it does not know', function (): void {
        $page = Page::factory()->published()->hidden()->at('/bedankt')->create([
            'published_at' => CarbonImmutable::parse('2026-11-23 09:00:00'),
            'updated_at' => CarbonImmutable::parse('2026-11-22 09:00:00'),
        ]);

        expect(pageScreen($page))
            ->toContain('<p class="paginakort-regel">Verborgen, dus niet in menu en sitemap. Gepubliceerd vandaag, laatst gewijzigd gisteren.</p>');
    });

    it('says a draft was never published, and who created it', function (): void {
        $editor = Editor::factory()->create(['name' => 'Menno']);
        $page = Page::factory()->at('/jeugd')->create(['created_by' => $editor->id]);

        expect(pageScreen($page))
            ->toContain('<p class="paginakort-regel">Concept, aangemaakt vandaag door Menno. Nog nooit gepubliceerd.</p>')
            ->toContain('<dt>Gemaakt</dt><dd>vandaag door Menno</dd>');
    });

    it('lists the type, the page above, the place in the menu, the pages below and the strips', function (): void {
        usePageTypes();
        $home = Page::factory()->published()->at('/')->atPosition(0)->create(['title' => 'Home']);
        $teams = Page::factory()->published()->under($home)->atPosition(0)->at('/teams')
            ->withStrips([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b')])
            ->create(['title' => 'Teams', 'type' => 'team', 'created_at' => CarbonImmutable::parse('2024-03-12 10:00:00')]);
        Page::factory()->published()->under($home)->atPosition(1)->at('/contact')->create();
        Page::factory()->under($teams)->at('/teams/heren-1')->create();

        expect(pageScreen($teams))
            ->toContain('<dl class="paginakort-feiten" aria-label="Over de pagina">')
            ->toContain('<dt>Soort</dt><dd>Teampagina</dd>')
            ->toContain('<dt>Ligt onder</dt><dd>Home</dd>')
            ->toContain('<dt>Hoofdmenu</dt><dd>Plek 1 van 2</dd>')
            ->toContain('<dt>Hieronder</dt><dd>1 pagina</dd>')
            ->toContain('<dt>Stroken</dt><dd>2, met 8 velden</dd>')
            ->toContain('<dt>Gemaakt</dt><dd>12 maart 2024</dd>')
            ->toContain('<p class="paginakort-noot">Wijzigingen op deze pagina slaan we direct op.');
    });

    it('lists an ordinary page at the top, outside the menu, with nothing below and no strips', function (): void {
        $page = Page::factory()->inMenu(false)->at('/actie')->create();

        expect(pageScreen($page))
            ->toContain('<dt>Soort</dt><dd>Gewone pagina</dd>')
            ->toContain('<dt>Ligt onder</dt><dd>Bovenaan</dd>')
            ->toContain('<dt>Hoofdmenu</dt><dd>Staat er niet in</dd>')
            ->toContain('<dt>Hieronder</dt><dd>Niets</dd>')
            ->toContain('<dt>Stroken</dt><dd>Nog geen</dd>')
            ->toContain('<dt>Bestanden</dt><dd>Geen</dd>');
    });

    it('counts the files of the working copy per kind, after the strips', function (): void {
        Storage::fake('public', ['url' => 'https://cdn.example.com']);
        [$first, $second] = Media::factory()->count(2)->create()->all();
        $page = Page::factory()->published()->at('/teams')
            ->withStrips([storedStrip('hero', ['foto' => $first->id])])
            ->withDraft([
                storedStrip('hero', ['foto' => $first->id]),
                storedStrip('hero', ['foto' => $second->id]),
                storedStrip('hero', ['foto' => Media::factory()->document()->create()->id]),
            ])
            ->create();
        SyncMediaUsage::run($page);

        $html = pageScreen($page);

        expect($html)->toContain('<dt>Bestanden</dt><dd>2 foto’s, 1 document</dd>')
            ->and(strpos($html, '<dt>Stroken</dt>'))->toBeLessThan(strpos($html, '<dt>Bestanden</dt>'));
    });
});

describe('the card "Bestanden op deze pagina"', function (): void {
    beforeEach(function (): void {
        useStripTypes();
        Storage::fake('public', ['url' => 'https://cdn.example.com']);
    });

    it('shows the files of the working copy small, in the order of the page, each opening in Media', function (): void {
        $photo = Media::factory()->withAlt('Het eerste team')->create(['name' => 'teamfoto-merwestad-1']);
        $document = Media::factory()->document()->create(['name' => 'opstelling-najaar']);
        $page = Page::factory()->published()->at('/teams')
            ->withStrips([storedStrip('hero', ['foto' => Media::factory()->create()->id])])
            ->withDraft([storedStrip('hero', ['foto' => $photo->id]), storedStrip('hero', ['foto' => $document->id])])
            ->create(['title' => 'Onze teams']);
        SyncMediaUsage::run($page);

        $html = pageScreen($page);

        expect($html)
            ->toContain('<section class="kaart" id="made-cms-bestanden" aria-labelledby="made-cms-bestanden-kop">')
            ->toContain('<h2 id="made-cms-bestanden-kop">Bestanden op deze pagina</h2>')
            ->toContain('<a class="tekstlink klein" href="/made-cms/media?q=Onze%20teams">Open in Media <span aria-hidden="true">→</span></a>')
            ->toContain('<a class="paginabestand" href="/made-cms/media?file='.$photo->id.'">')
            ->toContain('<img src="https://cdn.example.com/'.$photo->thumb_path.'" alt="" loading="lazy" decoding="async">')
            ->toContain('<span class="paginabestand-naam">teamfoto-merwestad-1.webp</span>')
            ->toContain('<a class="paginabestand" href="/made-cms/media?file='.$document->id.'">')
            ->toContain('<span class="paginabestand-beeld" data-kind="document">')
            ->toContain('<span class="paginabestand-naam">opstelling-najaar.pdf</span>')
            ->not->toContain('<span class="beeldkaart-stip" aria-hidden="true"></span>')
            ->not->toContain('nog geen alt-tekst (de amber stip)')
            ->and(strpos($html, 'teamfoto-merwestad-1.webp'))->toBeLessThan(strpos($html, 'opstelling-najaar.pdf'))
            ->and(strpos($html, 'Pagina’s hieronder'))->toBeLessThan(strpos($html, 'Bestanden op deze pagina'))
            ->and(strpos($html, 'Bestanden op deze pagina'))->toBeLessThan(strpos($html, 'Wat er eerder gebeurde'));
    });

    it('marks a photo without an alt text with an amber dot and says where it is filled in', function (): void {
        $photo = Media::factory()->create(['name' => 'teamfoto-merwestad-1']);
        $page = Page::factory()->published()->at('/teams')->withStrips([storedStrip('hero', ['foto' => $photo->id])])->create();
        SyncMediaUsage::run($page);

        expect(pageScreen($page))
            ->toContain('<span class="beeldkaart-stip" aria-hidden="true"></span>')
            ->toContain('<span class="paginabestand-naam">teamfoto-merwestad-1.webp<span class="sr-only">, geen alt-tekst</span></span>')
            ->toContain('<p class="kaart-tekst">Eén foto heeft nog geen alt-tekst (de amber stip). Vul je die in Media in, dan geldt hij overal. <a class="tekstlink" href="/made-cms/media?file='.$photo->id.'">Alt-tekst invullen</a></p>');
    });

    it('counts the photos without an alt text and leads to those of the library', function (): void {
        $page = Page::factory()->published()->at('/teams')
            ->withStrips([storedStrip('hero', ['foto' => Media::factory()->create()->id]), storedStrip('hero', ['foto' => Media::factory()->create()->id])])
            ->create();
        SyncMediaUsage::run($page);

        expect(pageScreen($page))
            ->toContain('<p class="kaart-tekst">2 foto’s hebben nog geen alt-tekst (de amber stip). Vul je ze in Media in, dan gelden ze overal. <a class="tekstlink" href="/made-cms/media?without_alt=1">Alt-teksten invullen</a></p>');
    });

    it('gives the ways to Media only to an editor who opens it, and fills in an alt text where the editor can', function (Role $role, bool $media, string $alt): void {
        $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
        $photo = Media::factory()->create();
        $page = Page::factory()->published()->at('/teams')->withStrips([storedStrip('hero', ['foto' => $photo->id])])->create();
        SyncMediaUsage::run($page);

        $html = pageScreen($page);

        expect(['links' => str_contains($html, 'href="/made-cms/media'), 'tile' => str_contains($html, '<span class="paginabestand">')])
            ->toBe(['links' => $media, 'tile' => ! $media])
            ->and($html)->toContain(str_replace(':photo', (string) $photo->id, $alt));
    })->with([
        'the content manager' => [Role::ContentManager, true, 'Vul je die in Media in, dan geldt hij overal. <a class="tekstlink" href="/made-cms/media?file=:photo">Alt-tekst invullen</a>'],
        'the owner' => [Role::Owner, false, 'Eén foto heeft nog geen alt-tekst (de amber stip). Wie Media beheert, vult hem in; dan geldt hij overal.</p>'],
        'the seo specialist' => [Role::SeoSpecialist, false, 'Vul je die in bij Alt-teksten, dan geldt hij overal. <a class="tekstlink" href="/made-cms/alt-texts?file=:photo#made-cms-afwerken">Alt-tekst invullen</a>'],
    ]);

    it('leaves out the share image, which has a card of its own', function (): void {
        $share = Media::factory()->create(['name' => 'deelbeeld']);
        $page = Page::factory()->published()->at('/teams')->withShareImage($share)->withStrips([storedStrip('hero', ['kop' => 'Welkom'])])->create();
        SyncMediaUsage::run($page);

        expect(pageScreen($page))
            ->toContain('<p class="kaart-tekst">Er staan nog geen bestanden op deze pagina.</p>')
            ->not->toContain('<span class="paginabestand-naam">deelbeeld.webp</span>');
    });

    it('says the files cannot be shown when the media disk gives no address, and leaves their count out', function (): void {
        $page = Page::factory()->published()->at('/teams')->withStrips([storedStrip('hero', ['foto' => Media::factory()->create()->id])])->create();
        SyncMediaUsage::run($page);
        config(['made-cms-package.media.disk' => 'missing']);

        expect(pageScreen($page))
            ->toContain('<p class="kaart-tekst">De bestanden zijn nu niet te tonen: de opslag van Media geeft geen adres waar ze te zien zijn.</p>')
            ->not->toContain('<dt>Bestanden</dt>');
    });
});

it('lists the versions of the page after the pages under it, the newest live without a way back', function (): void {
    useStripTypes();
    $this->travelTo(CarbonImmutable::parse('2026-11-23 15:00:00'));
    $menno = Editor::factory()->create(['name' => 'Menno de Vries']);
    $page = Page::factory()->published()->at('/team')->create(['title' => 'Team']);
    PageVersion::factory()->for($page)->number(1)->publishedBy($menno)->create(['published_at' => CarbonImmutable::parse('2024-03-12 10:00:00')]);
    PageVersion::factory()->for($page)->number(2)->withStrips([storedStrip('hero', ['kop' => 'Lid worden'], id: 'hero')])->create([
        'published_at' => CarbonImmutable::parse('2026-11-23 14:12:00'),
        'changes' => (new VersionChanges(first: false, changed: ['hero']))->toArray(),
    ]);

    $html = pageScreen($page);

    expect($html)
        ->toContain('<section class="kaart" id="made-cms-versies" aria-labelledby="made-cms-versies-kop">')
        ->toContain('Wat er eerder gebeurde')
        ->toContain('elke publicatie is een versie')
        ->toContain('1 strook gewijzigd: ‘Lid worden’')
        ->toContain('Versie 2 · vandaag, 14:12 · nu live')
        ->toContain('Voor het eerst gepubliceerd')
        ->toContain('Versie 1 · 12 maart 2024, 10:00 · Menno de Vries')
        ->toContain('<form class="versie-terug" method="post" action="/made-cms/pages/'.$page->id.'/versions/1/restore">')
        ->toContain('aria-label="Versie 1 terugzetten"')
        ->not->toContain('/versions/2/restore')
        ->not->toContain('Je concept gaat weg');

    expect(strpos($html, 'Pagina’s hieronder'))->toBeLessThan(strpos($html, 'Wat er eerder gebeurde'))
        ->and(strpos($html, 'Wat er eerder gebeurde'))->toBeLessThan(strpos($html, 'Weghalen'));
});

it('asks before a version takes the place of the draft', function (): void {
    $page = Page::factory()->published()->at('/team')->withStrips([])->withDraft([storedStrip('cards', id: 'nieuw')])->create();
    PageVersion::factory()->for($page)->number(1)->create();
    PageVersion::factory()->for($page)->number(2)->create();

    expect(pageScreen($page))
        ->toContain('<details class="bevestig versie-terug">')
        ->toContain('Je concept gaat weg: wat nog niet live staat, ben je kwijt.')
        ->toContain('<button type="submit" class="knop">Ja, zet versie 1 terug</button>');
});

it('names up to three strips of a change and counts the rest', function (): void {
    useStripTypes();
    $titles = ['Teams', 'Competitie', 'Training', 'Locatie', 'Contact'];
    $strips = array_map(fn (string $title): array => storedStrip('hero', ['kop' => $title], id: $title), $titles);
    $page = Page::factory()->published()->at('/team')->create();
    PageVersion::factory()->for($page)->withStrips($strips)->create(['changes' => (new VersionChanges(
        first: false,
        added: ['Teams'],
        changed: ['Competitie', 'Training'],
        moved: $titles,
        removed: [new Strip('weg', 'cards', true, [])],
    ))->toArray()]);

    expect(pageScreen($page))->toContain(
        '1 strook toegevoegd: ‘Teams’; 2 stroken gewijzigd: ‘Competitie’ en ‘Training’; 5 stroken verplaatst: ‘Teams’, ‘Competitie’, ‘Training’ en 2 andere; 1 strook verwijderd: ‘Kaarten’',
    );
});

it('says when the page has no versions yet', function (): void {
    $draft = Page::factory()->at('/nieuw')->create();
    $published = Page::factory()->published()->at('/oud')->create();

    expect(pageScreen($draft))->toContain('Nog niet gepubliceerd. Elke publicatie komt hier te staan als een versie die je kunt terugzetten.')
        ->and(pageScreen($published))->toContain('Nog geen versies. De volgende publicatie wordt versie 1.');
});

it('lists the versions of the home page too', function (): void {
    $home = Page::factory()->published()->at('/')->create(['title' => 'Home']);
    PageVersion::factory()->for($home)->create();

    expect(pageScreen($home))->toContain('Wat er eerder gebeurde')->toContain('Versie 1 · ');
});

it('says in the hint of the address that changing it leaves a redirect, for a page that was published', function (): void {
    $published = Page::factory()->published()->at('/teams')->create(['slug' => 'teams']);
    $draft = Page::factory()->at('/jeugd')->create(['slug' => 'jeugd']);

    expect(pageScreen($published))->toContain('Verander je dit, dan maken we vanzelf een redirect van het oude adres; de pagina’s hieronder verhuizen mee.')
        ->and(pageScreen($draft))->toContain('Het laatste stuk van het adres. De pagina’s hieronder verhuizen mee.');
});

it('names the address a page left in the hint while it sends its visitors on, with Redirects for whoever opens it', function (): void {
    $page = Page::factory()->published()->at('/teams')->create(['slug' => 'teams']);
    Redirect::factory()->at('/teams-overzicht')->toPage($page)->fromPage($page)->origin(RedirectOrigin::Moved)->create();

    expect(pageScreen($page))->toContain('Eerder /teams-overzicht. Dat adres stuurt nu door naar dit.')
        ->not->toContain('je vindt het terug bij Redirects');

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');

    expect(pageScreen($page))->toContain('Eerder /teams-overzicht. Dat adres stuurt nu door naar dit; je vindt het terug bij Redirects.');
});

describe('the card of the links from and to the page', function (): void {
    beforeEach(function (): void {
        useStripTypes();
        $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00:00'));
    });

    /**
     * Onze teams of design 15.2: a hero "Competitie" (strip c) with links to two pages of the site, twice to the NTTB,
     * once to Dordrecht Sport and once to an address of the site that is gone.
     */
    function teamsWithLinks(): Page
    {
        $page = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['kop' => 'Competitie'], id: 'c')])
            ->create(['title' => 'Onze teams']);
        $address = static fn (string $url, ?LinkCheckStatus $check = null): Link => ($check === null ? Link::factory() : Link::factory()->checked($check, LinkProblem::NotFound, failures: 1))
            ->create(['url' => $url, 'target_key' => LinkTarget::from(['url' => $url])?->key()]);
        $links = [
            Link::factory()->toPage(Page::factory()->published()->create())->create(),
            Link::factory()->toPage(Page::factory()->published()->create())->create(),
            $nttb = $address('https://www.nttb.example/competitie'),
            $nttb,
            $address('https://dordrechtsport.example'),
            $address('/competitie-2024', LinkCheckStatus::Broken),
        ];

        foreach ($links as $index => $link) {
            LinkUsage::factory()->create(['page_id' => $page->id, 'link_id' => $link->id, 'strip_id' => 'c', 'field' => 'knoppen.k'.$index.'.link']);
        }

        return $page;
    }

    it('counts the links to the site, elsewhere with their domains, and the broken ones with the first, as design 15.2', function (): void {
        expect(pageScreen(teamsWithLinks()))
            ->toContain('<h2 id="made-cms-links-kop">Links van en naar deze pagina</h2>')
            ->toContain('<li class="linkcijfer"><span class="linkcijfer-getal">2</span> <span class="linkcijfer-tekst">links naar andere pagina’s van je site</span></li>')
            ->toContain('<li class="linkcijfer"><span class="linkcijfer-getal">3</span> <span class="linkcijfer-tekst">links naar buiten · nttb.example, dordrechtsport.example</span></li>')
            ->toContain('<li class="linkcijfer alarm"><span class="linkcijfer-getal">1</span> <span class="linkcijfer-tekst">gebroken · /competitie-2024 bestaat niet meer</span></li>')
            ->not->toContain('Bekijk in Links');
    });

    it('says which pages link here and which redirect sends its visitors here, with its use in 30 days', function (): void {
        $page = teamsWithLinks();
        $home = Page::factory()->published()->at('/')->withStrips([storedStrip('hero', id: 'h')])->create(['title' => 'Home', 'slug' => '']);
        LinkUsage::factory()->create(['page_id' => $home->id, 'link_id' => Link::factory()->toPage($page)->create()->id, 'strip_id' => 'h']);
        Redirect::factory()->at('/teams-overzicht')->toPage($page)->create();
        AddressHit::factory()->at('/teams-overzicht')->outcome(HitOutcome::Redirected)->daysAgo(3)->from(VisitSource::Google, '')->hits(2)->create();

        expect(pageScreen($page))
            ->toContain('<h3 class="veldlabel">Hier komen bezoekers vandaan</h3>')
            ->toContain('<p class="kaart-tekst">1 pagina van je site linkt hierheen (Home). Eén redirect wijst hierheen: /teams-overzicht → /teams, 2 keer gebruikt in 30 dagen.</p>');
    });

    it('names an article that links here without the asterisks of the emphasis in its title', function (): void {
        $page = teamsWithLinks();
        $overview = Page::factory()->published()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws']);
        $article = Page::factory()->article($overview)->published()->withStrips([storedStrip('hero', id: 'h')])->create(['title' => 'De *open* dag']);
        LinkUsage::factory()->create(['page_id' => $article->id, 'link_id' => Link::factory()->toPage($page)->create()->id, 'strip_id' => 'h']);

        expect(pageScreen($page))
            ->toContain('1 pagina van je site linkt hierheen (De open dag).')
            ->not->toContain('*open*');
    });

    it('sums the use of more redirects and names their addresses', function (): void {
        $page = teamsWithLinks();
        Redirect::factory()->at('/teams-overzicht')->toPage($page)->create();
        Redirect::factory()->at('/elftallen')->toPage($page)->create();
        AddressHit::factory()->at('/elftallen')->outcome(HitOutcome::Redirected)->daysAgo(1)->from(VisitSource::Direct, '')->hits(5)->create();

        expect(pageScreen($page))
            ->toContain('<p class="kaart-tekst">2 redirects wijzen hierheen (/elftallen en /teams-overzicht), samen 5 keer gebruikt in 30 dagen.</p>');
    });

    it('says the page holds no links yet and nothing points here', function (): void {
        $page = Page::factory()->published()->withMeta('Jeugd', 'De jeugd.')->at('/jeugd')->withStrips([storedStrip('hero', id: 'h')])->create();

        expect(pageScreen($page))
            ->toContain('<p class="kaart-tekst">Er staan nog geen links op deze pagina.</p>')
            ->toContain('<p class="kaart-tekst">Geen pagina en geen redirect wijst hierheen.</p>')
            ->not->toContain('class="linkcijfers"');
    });

    it('leads to Links only for an editor who opens it', function (Role $role, bool $linked): void {
        $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');

        $page = teamsWithLinks();

        expect(str_contains(pageScreen($page), '<a class="tekstlink klein" href="/made-cms/links?view=pages&amp;page='.$page->id.'#made-cms-pagina-'.$page->id.'">Bekijk in Links <span aria-hidden="true">→</span></a>'))->toBe($linked);
    })->with([
        'the seo specialist' => [Role::SeoSpecialist, true],
        'the admin' => [Role::Admin, true],
        'the owner' => [Role::Owner, false],
    ]);

    it('asks the database the same, however many links the page holds', function (): void {
        noteRunningVersion();

        $page = teamsWithLinks();
        Redirect::factory()->at('/teams-overzicht')->toPage($page)->create();
        $queries = 0;
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });
        $count = function () use (&$queries, $page): int {
            $queries = 0;
            pageScreen($page);

            return $queries;
        };

        $few = $count();

        foreach (range(1, 12) as $index) {
            LinkUsage::factory()->create(['page_id' => $page->id, 'strip_id' => 'c', 'field' => 'extra.'.$index]);
        }

        expect($count())->toBe($few);
    });
});

describe('the line of Google under the sitemap switch', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00:00'));
    });

    it('says when Google last fetched the page', function (int $daysAgo, string $when): void {
        $page = Page::factory()->published()->at('/teams')->create();
        AddressHit::factory()->at('/teams')->outcome(HitOutcome::Page)->daysAgo($daysAgo)->from(VisitSource::Googlebot, '')->hits(1)->create();

        expect(pageScreen($page))
            ->toContain('<span class="veld-hint" id="made-cms-in_sitemap-noot">Laatst door Google bekeken: '.$when.'.</span>')
            ->toContain('aria-describedby="made-cms-in_sitemap-hint made-cms-in_sitemap-noot"')
            ->toContain('<span class="veld-hint" id="made-cms-in_sitemap-hint">');
    })->with([
        'days ago' => [3, '3 dagen geleden'],
        'yesterday' => [1, 'gisteren'],
        'today' => [0, 'vandaag'],
    ]);

    it('says nothing of Google while it never fetched the page', function (): void {
        $page = Page::factory()->published()->at('/teams')->create();
        AddressHit::factory()->at('/teams')->outcome(HitOutcome::Page)->daysAgo(1)->from(VisitSource::Bot, '')->hits(1)->create();

        expect(pageScreen($page))->not->toContain('made-cms-in_sitemap-noot')
            ->toContain('aria-describedby="made-cms-in_sitemap-hint"');
    });
});

describe('the other menus of the site', function (): void {
    beforeEach(function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    });

    it('gives a switch per menu after the one of the main menu, on for the menus that hold the page', function (): void {
        Page::factory()->published()->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact']);
        $page = Page::factory()->published()->inOtherMenu('footer', 1)->at('/lid-worden')->create(['title' => 'Lid worden']);
        Page::factory()->published()->inOtherMenu('footer', 2)->at('/privacy')->create(['title' => 'Privacy']);

        $html = pageScreen($page);

        expect($html)
            ->toContain('<label class="schakel-label" for="made-cms-in_menu">In het hoofdmenu</label>')
            ->toContain('<label class="schakel-label" for="made-cms-menu-footer">In Footermenu</label>')
            ->toContain('<span class="veld-hint" id="made-cms-menu-footer-hint">Plek 2 van 3 in Footermenu.</span>')
            ->toContain('<input type="hidden" name="menus[footer]" value="0">')
            ->toContain('id="made-cms-menu-footer" name="menus[footer]" value="1" checked aria-describedby="made-cms-menu-footer-hint"')
            ->toContain('<label class="schakel-label" for="made-cms-menu-top-bar">In Topbalk</label>')
            ->toContain('<span class="veld-hint" id="made-cms-menu-top-bar-hint">Aan zet je hem achteraan in Topbalk.</span>')
            ->toContain('id="made-cms-menu-top-bar" name="menus[top-bar]" value="1" aria-describedby="made-cms-menu-top-bar-hint"')
            ->and(strpos($html, 'made-cms-in_menu'))->toBeLessThan(strpos($html, 'made-cms-menu-footer'))
            ->and(strpos($html, 'made-cms-menu-footer'))->toBeLessThan(strpos($html, 'made-cms-menu-top-bar'));
    });

    it('says where a draft comes in a menu once it is published, and that a hidden page waits', function (): void {
        Page::factory()->published()->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact']);
        $draft = Page::factory()->inOtherMenu('footer', 1)->at('/lid-worden')->create(['title' => 'Lid worden']);
        $hidden = Page::factory()->published()->hidden()->inOtherMenu('footer', 2)->at('/privacy')->create(['title' => 'Privacy']);

        expect(pageScreen($draft))->toContain('Komt op plek 2 van 2 in Footermenu zodra je hem publiceert.')
            ->and(pageScreen($hidden))->toContain('Staat niet in Footermenu zolang hij verborgen is voor bezoekers.');
    });

    it('names the other menus that hold the page in short', function (): void {
        $page = Page::factory()->published()->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact']);
        Page::factory()->published()->inOtherMenu('footer', 1)->at('/privacy')->create(['title' => 'Privacy']);

        expect(pageScreen($page))->toContain('<dt>Footermenu</dt><dd>Plek 1 van 2</dd>')
            ->not->toContain('<dt>Topbalk</dt>');
    });

    it('offers only the switch of the main menu on a site without other menus', function (): void {
        config(['made-cms-package.menus' => []]);
        $page = Page::factory()->at('/contact')->create(['title' => 'Contact']);

        expect(pageScreen($page))->toContain('for="made-cms-in_menu">In het hoofdmenu</label>')
            ->not->toContain('name="menus[');
    });

    it('says once that a new page is ready, last in the menus it is in', function (): void {
        $this->post('made-cms/pages', ['title' => 'Jeugd', 'in_menu' => '1', 'menus' => ['footer' => '1', 'top-bar' => '0']]);
        $page = Page::query()->where('title', 'Jeugd')->sole();

        $this->get('made-cms/pages/'.$page->id)->assertSee('Hij staat als concept op /jeugd, bovenaan, achteraan in het hoofdmenu en Footermenu.');

        $this->post('made-cms/pages', ['title' => 'Actie', 'in_menu' => '0', 'menus' => ['footer' => '0', 'top-bar' => '1']]);
        $other = Page::query()->where('title', 'Actie')->sole();

        $this->get('made-cms/pages/'.$other->id)->assertSee('Hij staat als concept op /actie, bovenaan, achteraan in Topbalk.');

        $this->post('made-cms/pages', ['title' => 'Bedankt', 'in_menu' => '0']);
        $none = Page::query()->where('title', 'Bedankt')->sole();

        $this->get('made-cms/pages/'.$none->id)->assertSee('Hij staat als concept op /bedankt, bovenaan, in geen menu.');
    });
});

describe('the tags of the page', function (): void {
    it('shows the tags of the page in the basics, closed, with every tag to tick and a field for a new one', function (): void {
        $actie = Tag::factory()->named('Actie')->create();
        $nakijken = Tag::factory()->named('Nakijken')->create();
        $page = Page::factory()->withTags($actie, 'Archief')->at('/contact')->create(['title' => 'Contact']);
        Page::factory()->withTags($actie, $nakijken)->create();

        $html = pageScreen($page);
        $basics = str($html)->after('<section class="kaart" aria-labelledby="made-cms-basis">')->before('</section>')->value();

        expect($basics)
            ->toContain('<details class="tagvak">')
            ->toContain('<span class="schakel-label">Tags</span><span class="tagvak-namen"><span class="boomrij-tag">Actie</span><span class="boomrij-tag">Archief</span></span>')
            ->toContain('<input type="hidden" name="tags_sent" value="1">')
            ->toContain('<div class="tagkeuze-lijst" role="group" aria-label="Tags van Contact">')
            ->toContain('name="tags[]" value="'.$actie->id.'" checked><span class="tagkeuze-naam">Actie</span><span class="tagkeuze-aantal">2 pagina’s</span>')
            ->toContain('name="tags[]" value="'.$nakijken->id.'"><span class="tagkeuze-naam">Nakijken</span><span class="tagkeuze-aantal">1 pagina</span>')
            ->toContain('<label for="made-cms-new_tag">Nieuwe tag</label>')
            ->toContain('name="new_tag" value=""')
            ->toContain('Tags zie je alleen hier, niet op de site.')
            ->and(strpos($basics, 'name="tags_sent"'))->toBeLessThan(strpos($basics, '>Opslaan</button>'));
    });

    it('says that a page has no tags yet, and offers only a new one on a site without tags', function (): void {
        $page = Page::factory()->at('/contact')->create(['title' => 'Contact']);

        expect(pageScreen($page))
            ->toContain('<span class="tagvak-namen"><span class="veld-hint">Nog geen tags</span></span>')
            ->toContain('name="new_tag"')
            ->not->toContain('tagkeuze-lijst');
    });

    it('opens the tags again with the choice of the editor after a refusal', function (): void {
        $actie = Tag::factory()->named('Actie')->create();
        $page = Page::factory()->withTags('Archief')->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
        Page::factory()->withTags($actie)->create();
        $archief = Tag::query()->named(TagName::fromString('Archief'))->firstOrFail();

        $this->from('/made-cms/pages/'.$page->id)->put('made-cms/pages/'.$page->id, [
            'title' => 'Contact', 'slug' => 'contact', 'parent_id' => '', 'in_menu' => '1',
            'tags_sent' => '1', 'tags' => [$actie->id], 'new_tag' => str_repeat('a', 41),
        ]);

        expect(pageScreen($page))
            ->toContain('<details class="tagvak" open>')
            ->toContain('name="tags[]" value="'.$actie->id.'" checked>')
            ->toContain('name="tags[]" value="'.$archief->id.'">')
            ->toContain('name="new_tag" value="'.str_repeat('a', 41).'"')
            ->toContain('<p class="veld-fout" id="made-cms-new_tag-fout">Houd de naam van een tag op hooguit 40 tekens.</p>');
    });
});

it('offers the overview type of a collection only to the page that lists its articles', function (): void {
    useCollections();
    $overview = newsOverview();
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    expect(pageScreen($overview))->toContain('<option value="nieuwsoverzicht" selected>Nieuwsoverzicht</option>')
        ->and(pageScreen($about))->not->toContain('value="nieuwsoverzicht"');
});

it('keeps the overview page of a collection from going while articles hang under it, and says how many', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/open-dag')->create();
    Page::factory()->article($overview)->at('/nieuws/kerst')->create();

    expect(pageScreen($overview))
        ->toContain('Verwijderen kan nog niet: onder deze pagina staan 2 berichten.')
        ->toContain('<button type="button" class="knop stil" disabled>Verwijderen</button>');
});
