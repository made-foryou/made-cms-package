<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
});

function metaScreen(string $query = '', Role $role = Role::SeoSpecialist): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/meta-tags'.$query)
        ->assertOk()
        ->getContent();
}

/**
 * The site of the design, smaller: Home in order, Trainingstijden with a title that is too long and no description,
 * Onze teams with a description near the limit, Contact with a description that is too long, and a draft.
 *
 * @return array{home: Page, training: Page, teams: Page, contact: Page, draft: Page}
 */
function metaScreenSite(): array
{
    useStripTypes();

    return [
        'home' => Page::factory()->published()->at('/')->atPosition(0)->withMeta(null, 'Welkom bij de club.')->create(['title' => 'Home']),
        'training' => Page::factory()->published()->at('/trainingstijden')->atPosition(1)->withMeta(str_repeat('t', 71))
            ->withStrips([storedStrip('hero', ['intro' => 'We trainen op dinsdag en donderdag in Mountain Network. Kom gerust een keer meespelen.'])])
            ->create(['title' => 'Trainingstijden']),
        'teams' => Page::factory()->published()->at('/teams')->atPosition(2)->withMeta('Onze teams', str_repeat('o', 150))->create(['title' => 'Onze teams']),
        'contact' => Page::factory()->published()->at('/contact')->atPosition(3)->withMeta('Contact', str_repeat('c', 160))->create(['title' => 'Contact']),
        'draft' => Page::factory()->at('/nieuw')->atPosition(4)->create(['title' => 'Nieuw']),
    ];
}

/**
 * Three articles under the news overview: De open dag (emphasis in its title, no summary or text), Oud (a summary) and
 * Weg (taken off the site).
 *
 * @return array{overview: Page, open: Page, old: Page, gone: Page}
 */
function metaScreenArticles(): array
{
    useCollections();
    $overview = newsOverview();

    return [
        'overview' => $overview,
        'open' => Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->datedAt(CarbonImmutable::parse('2026-12-08 10:00:00'))->create(['title' => 'De *open* dag']),
        'old' => Page::factory()->article($overview)->published()->at('/nieuws/oud')->datedAt(CarbonImmutable::parse('2026-10-01 10:00:00'))->create(['title' => 'Oud', 'summary' => 'Wat er in oktober gebeurde.']),
        'gone' => Page::factory()->article($overview)->at('/nieuws/weg')->datedAt(CarbonImmutable::parse('2026-11-01 10:00:00'))->create(['title' => 'Weg']),
    ];
}

it('opens the Meta-overzicht at its own address', function (): void {
    expect(route('made-cms-package.screens.meta-tags', [], false))->toBe('/made-cms/meta-tags');
});

it('opens for whoever opens the meta overview, and for no one else', function (Role $role, bool $opens): void {
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/meta-tags')
        ->assertStatus($opens ? 200 : 403);
})->with([
    'the admin' => [Role::Admin, true],
    'the seo specialist' => [Role::SeoSpecialist, true],
    'the content manager' => [Role::ContentManager, false],
    'the webmaster' => [Role::Webmaster, false],
    'the owner' => [Role::Owner, false],
]);

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/meta-tags')->assertRedirect(route('made-cms-package.login'));
});

it('is never stored by a cache, framed or indexed', function (): void {
    $response = $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->get('made-cms/meta-tags')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('says what the screen is for and how many pages need work, with the way to work through them', function (): void {
    ['training' => $training] = metaScreenSite();

    expect(metaScreen())
        ->toContain('<span class="eyebrow">Vindbaarheid</span>')
        ->toContain('<h1 id="made-cms-titel">Meta-overzicht</h1>')
        ->toContain('<p class="intro">Titel en omschrijving zijn wat Google van een pagina laat zien. Elke pagina hoort er één van elk te hebben, kort genoeg om niet afgekapt te worden. 2 pagina’s halen dat nu niet; je loopt ze hier af in de volgorde van het menu.</p>')
        ->toContain('<a class="knop" href="/made-cms/meta-tags?filter=missing&amp;page='.$training->id.'#made-cms-afwerken">Werk de 2 punten af</a>')
        ->toContain('<a class="navitem actief" href="/made-cms/meta-tags" aria-current="page">');
});

it('filters the pages google shows by how their texts measure up, and offers all pages', function (): void {
    metaScreenSite();

    expect(metaScreen())->toContain(
        '<button type="submit" class="filter" name="filter" value="missing" aria-pressed="true" data-filter="missing"><span class="filter-bol alarm" aria-hidden="true"></span>1 zonder omschrijving</button>',
        '<button type="submit" class="filter" name="filter" value="long" aria-pressed="false" data-filter="long"><span class="filter-bol let" aria-hidden="true"></span>1 te lang</button>',
        '<button type="submit" class="filter" name="filter" value="ok" aria-pressed="false" data-filter="ok"><span class="filter-bol goed" aria-hidden="true"></span>2 in orde</button>',
        '<button type="submit" class="filter" name="filter" value="all" aria-pressed="false" data-filter="all">Alle 5 pagina’s</button>',
    );
});

it('offers the pages and the articles apart once the site has articles, keeping the filter and the open page', function (): void {
    ['contact' => $contact] = metaScreenSite();

    expect(metaScreen())->not->toContain('name="soort"');

    metaScreenArticles();

    $html = metaScreen('?filter=long&page='.$contact->id.'&done=1');
    $kinds = substr($html, (int) strpos($html, 'aria-label="Pagina’s of berichten"'), 900);

    expect($kinds)->toContain(
        '<input type="hidden" name="filter" value="long">',
        '<input type="hidden" name="page" value="'.$contact->id.'">',
    )->not->toContain('name="done"')
        ->and($html)->toContain(
            '<button type="submit" class="filter" name="soort" value="alles" aria-pressed="true">Alles</button>',
            '<button type="submit" class="filter" name="soort" value="paginas" aria-pressed="false">6 pagina’s</button>',
            '<button type="submit" class="filter" name="soort" value="berichten" aria-pressed="false">3 berichten</button>',
            'data-filter="all">Alle 9</button>',
            '<span>Eerst de pagina’s in de volgorde van het menu, dan de berichten</span>',
        );
});

it('narrows the list to the articles, newest first, named after their collection', function (): void {
    metaScreenSite();
    ['open' => $open] = metaScreenArticles();

    $html = metaScreen('?soort=berichten&filter=all');

    expect($html)->toContain(
        '<button type="submit" class="filter" name="soort" value="berichten" aria-pressed="true">3 berichten</button>',
        '<input type="hidden" name="soort" value="berichten">',
        'data-filter="all">Alle 3 berichten</button>',
        '<span>Het nieuwste bericht eerst</span>',
        '<a class="metarij open" href="/made-cms/meta-tags?soort=berichten&amp;filter=all&amp;page='.$open->id.'#made-cms-afwerken" aria-current="true">',
        '<span class="metarij-reden">Van de site gehaald: Google toont het niet</span>',
    )->and(preg_match_all('/<span class="metarij-naam">([^<]+)<\/span>/', $html, $names))->toBe(3)
        ->and($names[1])->toBe(['Nieuws › De open dag', 'Nieuws › Weg', 'Nieuws › Oud']);
});

it('speaks of the articles in the intro once the list holds only articles', function (): void {
    metaScreenArticles();

    expect(metaScreen('?soort=berichten'))->toContain(
        'Elk bericht hoort er één van elk te hebben, kort genoeg om niet afgekapt te worden. Eén bericht haalt dat nu niet; je loopt het hier af.',
    );
});

it('speaks of the articles in the finished panel once every article Google shows is in order', function (): void {
    useCollections();
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/oud')->datedAt(CarbonImmutable::parse('2026-10-01 10:00:00'))->create(['title' => 'Oud', 'summary' => 'Wat er in oktober gebeurde.']);

    expect(metaScreen('?soort=berichten'))->toContain(
        'Het bericht dat Google toont heeft er een van elk, kort genoeg om niet afgekapt te worden.',
        '<h2 id="made-cms-meta-klaar">Elk bericht heeft een titel en een omschrijving die passen.</h2>',
        'Maak je een nieuw bericht of verander je een titel, dan zie je het hier vanzelf weer terug.',
        'Wil je toch iets aanpassen? Klik een bericht in de lijst.',
    );
});

it('speaks of the pages and the articles in the intro while the list holds both', function (): void {
    metaScreenSite();
    metaScreenArticles();

    expect(metaScreen())->toContain('Elke pagina en elk bericht hoort er één van elk te hebben')
        ->toContain('ervan halen dat nu niet; je loopt ze hier af, eerst de pagina’s in de volgorde van het menu, dan de berichten.')
        ->not->toContain('pagina’s halen dat nu niet');
});

it('names no article in the intro and the finished panel of a site without articles', function (): void {
    Page::factory()->published()->at('/')->withMeta('Home', 'Welkom bij de club.')->create(['title' => 'Home']);

    expect(metaScreen())->toContain(
        'De pagina die Google toont heeft er een van elk',
        '<h2 id="made-cms-meta-klaar">Elke pagina heeft een titel en een omschrijving die passen.</h2>',
        'Wil je toch iets aanpassen? Klik een pagina in de lijst.',
    );
});

it('opens an article with its own description apart from the summary Google gets without one', function (): void {
    ['old' => $old] = metaScreenArticles();

    $html = metaScreen('?soort=berichten&page='.$old->id);

    expect($html)->toContain(
        '<h2 id="made-cms-meta-pagina">Oud</h2>',
        '<input type="hidden" name="soort" value="berichten">',
        'placeholder="Wat er in oktober gebeurde." aria-describedby="made-cms-meta_description-lengte" data-meta-field="description"></textarea>',
        '27 / 155 · uit het bericht',
        '&quot;descriptionFallback&quot;:&quot;Wat er in oktober gebeurde.&quot;',
    );
});

it('names the article of the round in the panel without its emphasis', function (): void {
    ['open' => $open] = metaScreenArticles();

    expect(metaScreen('?soort=berichten'))->toContain(
        '<span class="eyebrow">Bericht 1 van 1</span>',
        '<h2 id="made-cms-meta-pagina">De open dag</h2>',
        '<form class="formulier" method="post" action="/made-cms/meta-tags/'.$open->id.'"',
    );
});

it('keeps the open page and the progress of the round when the filter changes', function (): void {
    ['contact' => $contact] = metaScreenSite();

    expect(metaScreen('?page='.$contact->id.'&done=1'))
        ->toContain('<input type="hidden" name="page" value="'.$contact->id.'">')
        ->toContain('<input type="hidden" name="done" value="1">');
});

it('lists the pages in the order of the menu with a bar for the title and the description', function (): void {
    ['home' => $home] = metaScreenSite();

    $html = metaScreen('?filter=all');

    expect($html)->toContain(
        '<a class="metarij" href="/made-cms/meta-tags?filter=all&amp;page='.$home->id.'#made-cms-afwerken">',
        '<span class="metabalk past"><svg viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="metabalk-spoor" width="100" height="6"/><rect class="metabalk-vulling" width="22" height="6"/></svg><span class="sr-only">Titel 13 van 60 tekens</span></span>',
        '<span class="metabalk te-lang"><svg viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="metabalk-spoor" width="100" height="6"/><rect class="metabalk-vulling" width="100" height="6"/></svg><span class="sr-only">Titel 71 tekens, te lang</span></span>',
        '<span class="sr-only">Omschrijving ontbreekt</span>',
        '<span class="metabalk krap"><svg viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="metabalk-spoor" width="100" height="6"/><rect class="metabalk-vulling" width="97" height="6"/></svg><span class="sr-only">Omschrijving 150 van 155 tekens, bijna te lang</span></span>',
        '<span class="sr-only">Omschrijving 160 tekens, te lang</span>',
        '<span class="metarij-reden">Concept: Google toont hem nog niet</span>',
        '<p class="metalijst-uitleg">De balkjes zijn de lengte ten opzichte van wat Google toont: 60 tekens voor een titel, 155 voor een omschrijving. Rood is leeg of te lang, amber loopt tegen de grens aan.</p>',
    )->and(preg_match_all('/<span class="metarij-naam">([^<]+)<\/span>/', $html, $names))->toBe(5)
        ->and($names[1])->toBe(['Home', 'Trainingstijden', 'Onze teams', 'Contact', 'Nieuw']);
});

it('opens the first point beside the list, with its place in the round and what Google shows', function (): void {
    ['training' => $training, 'contact' => $contact] = metaScreenSite();

    expect(metaScreen())->toContain(
        '<a class="metarij open" href="/made-cms/meta-tags?filter=missing&amp;page='.$training->id.'#made-cms-afwerken" aria-current="true">',
        '<section class="kaart metapaneel" id="made-cms-afwerken" tabindex="-1" aria-labelledby="made-cms-meta-pagina">',
        '<span class="eyebrow">Pagina 1 van 2</span>',
        '<h2 id="made-cms-meta-pagina">Trainingstijden</h2>',
        '<span class="stappen" aria-hidden="true"><span class="stap actief"></span><span class="stap"></span></span>',
        '<span class="metavoortgang-tekst">0 van 2 gedaan</span>',
        '<form class="formulier" method="post" action="/made-cms/meta-tags/'.$training->id.'" data-meta',
        '<input type="hidden" name="filter" value="missing">',
        '<figcaption class="google-bijschrift">Zo toont Google het, ongeveer</figcaption>',
        '<span class="google-adres">localhost › trainingstijden</span>',
        '<span class="google-tekst leeg" data-meta-preview="description">Geen omschrijving: Google kiest zelf een stuk tekst van de pagina.</span>',
        'placeholder="Trainingstijden · TTV Merwestad"',
        'aria-describedby="made-cms-meta_title-lengte"',
        '<span class="sr-only" id="made-cms-meta_title-lengte" data-meta-said="title">Titel 71 tekens, te lang</span>',
        '<span class="metameter-teller veld-teller te-lang" aria-hidden="true" data-meta-count="title">71 / 60</span>',
        '<span class="metameter-teller veld-teller ontbreekt" aria-hidden="true" data-meta-count="description">0 / 155</span>',
        '<button type="submit" class="knop">Opslaan en volgende</button>',
        '<a class="tekstlink" href="/made-cms/meta-tags?filter=missing&amp;page='.$contact->id.'#made-cms-afwerken">Overslaan</a>',
        '<p class="metapaneel-noot">Opslaan zet het direct live; de sitemap gaat vanzelf mee.</p>',
    );
});

it('proposes a description from the text of the page, with its length', function (): void {
    metaScreenSite();

    expect(metaScreen())->toContain(
        '<span class="metavoorstel-kop">Voorstel uit de paginatekst</span>',
        '<p class="metavoorstel-tekst" data-meta-suggestion>We trainen op dinsdag en donderdag in Mountain Network. Kom gerust een keer meespelen.</p>',
        '<button type="button" class="knop stil" hidden data-meta-suggest>Gebruik dit voorstel</button>',
        '<span class="metavoorstel-lengte">86 tekens, past.</span>',
    );
});

it('passes the last point by to a new round with the points passed by', function (): void {
    ['contact' => $contact] = metaScreenSite();

    expect(metaScreen('?page='.$contact->id.'&done=1'))
        ->toContain('<span class="eyebrow">Pagina 3 van 3</span>')
        ->toContain('<span class="stappen" aria-hidden="true"><span class="stap gedaan"></span><span class="stap"></span><span class="stap actief"></span></span>')
        ->toContain('<span class="metavoortgang-tekst">1 van 3 gedaan</span>')
        ->toContain('<a class="tekstlink" href="/made-cms/meta-tags?filter=missing#made-cms-afwerken">Overslaan</a>');
});

it('opens the only point left without a way to pass it by', function (): void {
    Page::factory()->published()->at('/')->withMeta(null, 'Welkom bij de club.')->create(['title' => 'Home']);
    Page::factory()->published()->at('/teams')->create(['title' => 'Onze teams']);

    expect(metaScreen('?done=1'))
        ->toContain('<span class="eyebrow">Pagina 2 van 2</span>')
        ->toContain('<span class="metavoortgang-tekst">1 van 2 gedaan</span>')
        ->not->toContain('>Overslaan</a>')
        ->not->toContain('class="metavoorstel"');
});

it('opens a page that is no point on its own, with the plain save', function (): void {
    ['teams' => $teams, 'draft' => $draft] = metaScreenSite();

    expect(metaScreen('?page='.$teams->id))
        ->toContain('<span class="eyebrow">In orde</span>')
        ->toContain('<button type="submit" class="knop">Opslaan</button>')
        ->not->toContain('class="metavoortgang"')
        ->not->toContain('>Overslaan</a>')
        ->and(metaScreen('?filter=all&page='.$draft->id))
        ->toContain('<span class="eyebrow">Concept: Google toont hem nog niet</span>');
});

it('shows one bar for the progress of a long round', function (): void {
    for ($i = 0; $i < 13; $i++) {
        Page::factory()->published()->at('/pagina-'.$i)->atPosition($i)->create();
    }

    expect(metaScreen('?done=4'))
        ->toContain('<span class="eyebrow">Pagina 5 van 17</span>')
        ->toContain('<svg class="metavoortgang-balk" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="metabalk-spoor" width="100" height="6"/><rect class="metabalk-vulling" width="24" height="6"/></svg>')
        ->not->toContain('class="stappen"');
});

it('says when every page Google shows is in order', function (): void {
    Page::factory()->published()->at('/')->withMeta(null, 'Welkom bij de club.')->create(['title' => 'Home']);
    Page::factory()->published()->at('/teams')->withMeta('Onze teams', 'Alle teams van de club.')->create(['title' => 'Onze teams']);

    expect(metaScreen())
        ->toContain('Alle 2 pagina’s die Google toont hebben er een van elk, kort genoeg om niet afgekapt te worden. Er is niets te doen; verandert er iets, dan zie je het hier weer.</p>')
        ->toContain('data-filter="ok"><span class="filter-bol goed" aria-hidden="true"></span>2 in orde</button>')
        ->toContain('<span class="metastand-klaar">Niets zonder omschrijving, niets te lang.</span>')
        ->toContain('<h2 id="made-cms-meta-klaar">Elke pagina heeft een titel en een omschrijving die passen.</h2>')
        ->toContain('<p class="kaart-tekst">Titels blijven onder de 60 tekens, omschrijvingen onder de 155.')
        ->toContain('<p class="kaart-tekst">Wil je toch iets aanpassen? Klik een pagina in de lijst.</p>')
        ->not->toContain('data-filter="missing"')
        ->not->toContain('class="knop" href="/made-cms/meta-tags?')
        ->not->toContain('Wat je nu kunt doen')
        ->not->toContain('class="kaart metapaneel"');
});

it('points at Alt-teksten once every page is in order, for whoever opens it and while images have no alt text', function (): void {
    Page::factory()->published()->at('/')->withMeta(null, 'Welkom bij de club.')->create(['title' => 'Home']);
    Media::factory()->count(2)->create();
    Media::factory()->decorative()->create();

    expect(metaScreen())
        ->toContain('<h3>Wat je nu kunt doen</h3>')
        ->toContain('<li class="punt"><a class="tekstlink" href="/made-cms/alt-texts">Alt-teksten</a> <span class="punt-meta">2 afbeeldingen hebben er nog geen</span></li>')
        ->and(metaScreen('', Role::Admin))->toContain('href="/made-cms/alt-texts">Alt-teksten</a>');

    Media::query()->update(['alt' => 'Het eerste team']);

    expect(metaScreen())->not->toContain('Wat je nu kunt doen');
});

it('points at Redirects once every page is in order, for whoever opens it and while visitors find dead doors', function (): void {
    Page::factory()->published()->at('/')->withMeta(null, 'Welkom bij de club.')->create(['title' => 'Home']);
    foreach (['/contact.html' => VisitSource::Google, '/lid-worden-oud' => VisitSource::Direct, '/oude-feed' => VisitSource::Bot] as $path => $source) {
        NotFoundPath::factory()->at($path)->create();
        AddressHit::factory()->at($path)->outcome(HitOutcome::NotFound)->daysAgo(1)->from($source)->create();
    }
    NotFoundPath::factory()->at('/oude-agenda')->ignoredAt(now()->toImmutable())->create();

    expect(metaScreen())
        ->toContain('<li class="punt"><a class="tekstlink" href="/made-cms/redirects">Redirects</a> <span class="punt-meta">2 adressen waar bezoekers een dichte deur vonden</span></li>')
        ->and(metaScreen('', Role::Admin))->toContain('href="/made-cms/redirects">Redirects</a>');

    NotFoundPath::query()->delete();

    expect(metaScreen())->not->toContain('Wat je nu kunt doen');
});

it('says when Google shows no page of the site yet', function (): void {
    Page::factory()->at('/nieuw')->create(['title' => 'Nieuw']);

    expect(metaScreen())
        ->toContain('Google toont nog geen pagina van de site. Een pagina telt hier mee zodra hij gepubliceerd is en Google hem mag tonen.</p>')
        ->toContain('data-filter="all">1 pagina</button>')
        ->toContain('<span class="metarij-reden">Concept: Google toont hem nog niet</span>')
        ->not->toContain('class="kaart metaklaar"');
});

it('never refuses its address: what it does not know is left out', function (string $query): void {
    metaScreenSite();

    expect(metaScreen($query))->toContain('<span class="eyebrow">Pagina 1 van 2</span>');
})->with([
    'lists' => ['?filter[]=all&page[]=1&done[]=2'],
    'unknown filter' => ['?filter=zwembad'],
    'a page that is not there' => ['?page=999999999'],
    'a page id far too large' => ['?page=99999999999999999999999'],
    'negative numbers' => ['?page=-3&done=-2'],
    'a round too large' => ['?done=99999999'],
    'an unknown kind' => ['?soort=zwembad'],
    'a kind as a list' => ['?soort[]=berichten'],
    'a kind without articles' => ['?soort=berichten'],
]);

it('asks the database the same, however many pages the site has', function (): void {
    noteRunningVersion();

    $queries = 0;
    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries++;
    });
    $count = function () use (&$queries): int {
        $queries = 0;
        metaScreen();

        return $queries;
    };

    metaScreenSite();
    ['overview' => $overview] = metaScreenArticles();
    $few = $count();
    Page::factory()->count(12)->sequence(fn ($sequence) => ['position' => 10 + $sequence->index])
        ->published()->withStrips([storedStrip()])
        ->create()
        ->each(fn (Page $page) => $page->route()->create(['path' => '/extra-'.$page->id]));
    Page::factory()->count(12)->article($overview)->published()->withStrips([storedStrip()])
        ->create()
        ->each(fn (Page $page) => $page->route()->create(['path' => '/nieuws/extra-'.$page->id]));

    expect($count())->toBe($few);
});
