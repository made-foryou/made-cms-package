<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
});

function startPageFor(Role ...$roles): string
{
    $editor = Editor::factory()->withRoles(...$roles)->create(['name' => 'Menno Tempelaar']);

    return (string) test()->actingAs($editor, 'made-cms')->get('made-cms/start')->assertOk()->getContent();
}

/**
 * The menu groups of the page, each with the labels of its items, in the order of the page.
 *
 * @return array<string, list<string>>
 */
function startPageMenu(string $html): array
{
    preg_match('/<nav class="zijbalk"[^>]*>(.*?)<\/nav>/s', $html, $nav);
    preg_match_all('/<div class="navblok">\s*<p class="navgroep">(.*?)<\/p>(.*?)<\/div>/s', $nav[1] ?? '', $groups, PREG_SET_ORDER);

    $menu = [];

    foreach ($groups as [, $label, $items]) {
        preg_match_all('/<a class="navitem[^"]*"[^>]*>.*?<\/span>(.*?)<\/a>/s', $items, $links);
        $menu[html_entity_decode($label)] = array_map(fn (string $link): string => html_entity_decode(trim($link)), $links[1]);
    }

    return $menu;
}

it('serves the start page on the cms prefix', function (): void {
    expect(route('made-cms-package.start', [], false))->toBe('/made-cms/start');
});

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/start')
        ->assertRedirect(route('made-cms-package.login'));
});

it('is never stored by a cache, framed or indexed', function (): void {
    $response = $this->actingAs(Editor::factory()->withRoles(Role::Owner)->create(), 'made-cms')
        ->get('made-cms/start')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<title>Start · TTV Merwestad</title>', false);

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('gets no launcher tile on top of it', function (): void {
    config(['made-cms-package.launcher.allowed_ips' => ['127.0.0.1']]);

    expect(startPageFor(Role::Owner))->not->toContain('<made-cms-launcher');
});

it('shows the menu of the editor’s roles', function (array $roles, array $menu): void {
    expect(startPageMenu(startPageFor(...$roles)))->toBe($menu);
})->with([
    'content manager' => [[Role::ContentManager], [
        'Je site' => ['Alle pagina’s'],
        'Verzamelingen' => ['Nieuws', 'Media'],
        'Formulieren' => ['Berichten'],
    ]],
    'seo specialist' => [[Role::SeoSpecialist], [
        'Je site' => ['Alle pagina’s'],
        'Vindbaarheid' => ['Meta-overzicht', 'Alt-teksten', 'Links', 'Redirects', 'Sitemap', 'Zoekwoorden'],
    ]],
    'webmaster' => [[Role::Webmaster], [
        'Je site' => ['Alle pagina’s'],
        'Verzamelingen' => ['Nieuws', 'Media'],
        'Formulieren' => ['Formulieren', 'Berichten'],
        'Vindbaarheid' => ['Links', 'Redirects'],
        'Beheer' => ['Gebruikers en rollen', 'Back-ups', 'Logboek', 'Domein en certificaat'],
    ]],
    'owner' => [[Role::Owner], [
        'Je site' => ['Alle pagina’s'],
        'Verzamelingen' => ['Nieuws'],
        'Formulieren' => ['Berichten'],
    ]],
    'admin' => [[Role::Admin], [
        'Je site' => ['Alle pagina’s'],
        'Verzamelingen' => ['Nieuws', 'Media'],
        'Formulieren' => ['Formulieren', 'Berichten'],
        'Vindbaarheid' => ['Meta-overzicht', 'Alt-teksten', 'Links', 'Redirects', 'Sitemap', 'Zoekwoorden'],
        'Beheer' => ['Gebruikers en rollen', 'Back-ups', 'Logboek', 'Domein en certificaat'],
    ]],
    'content manager and seo specialist' => [[Role::ContentManager, Role::SeoSpecialist], [
        'Je site' => ['Alle pagina’s'],
        'Verzamelingen' => ['Nieuws', 'Media'],
        'Formulieren' => ['Berichten'],
        'Vindbaarheid' => ['Meta-overzicht', 'Alt-teksten', 'Links', 'Redirects', 'Sitemap', 'Zoekwoorden'],
    ]],
]);

it('lists the pages of the menu under the site', function (): void {
    $about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);
    Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home']);
    Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);
    Page::factory()->atPosition(2)->inMenu(false)->at('/bedankt')->create(['title' => 'Bedankt']);

    expect(startPageMenu(startPageFor(Role::Owner))['Je site'])->toBe(['Alle pagina’s', 'Home', 'Over ons', 'Team']);
});

it('links only to the screens the editor opens, from the menu and from the blocks', function (Role $role): void {
    $html = startPageFor($role);

    foreach (Screen::cases() as $screen) {
        $link = 'href="/made-cms/'.$screen->value.'"';

        in_array($screen, $role->screens(), true)
            ? expect($html)->toContain($link)
            : expect($html)->not->toContain($link);
    }
})->with(Role::cases());

it('marks start as the current menu item', function (): void {
    $html = startPageFor(Role::Owner);

    expect($html)->toContain('href="/made-cms/start" aria-current="page"')
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);
});

it('greets the editor by first name and shows their roles', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-10-28 09:30'));

    expect(startPageFor(Role::ContentManager, Role::SeoSpecialist))
        ->toContain('Goedemorgen, Menno.')
        ->toContain('Woensdag 28 oktober')
        ->toContain('Contentbeheerder · SEO-specialist');
});

it('greets by the time of day', function (string $time, string $greeting): void {
    Carbon::setTestNow(Carbon::parse("2026-10-28 {$time}"));

    expect(startPageFor(Role::Owner))->toContain($greeting.', Menno.');
})->with([
    ['06:00', 'Goedemorgen'],
    ['12:00', 'Goedemiddag'],
    ['18:00', 'Goedenavond'],
    ['02:00', 'Goedenavond'],
]);

it('fills the blocks with the example of the editor’s role', function (Role $role, string $seen, string $unseen): void {
    expect(startPageFor($role))
        ->toContain('Verder waar je was')
        ->toContain('Hier moet iets mee')
        ->toContain('Hoe je site het doet')
        ->toContain('Snel naar')
        ->toContain($seen)
        ->not->toContain($unseen);
})->with([
    [Role::ContentManager, 'Over ons staat al 6 dagen als concept', '7 pagina’s zonder meta-omschrijving'],
    [Role::SeoSpecialist, '7 pagina’s zonder meta-omschrijving', 'Over ons staat al 6 dagen als concept'],
    [Role::Webmaster, 'Contactformulier: 1 verzending mislukt', '7 pagina’s zonder meta-omschrijving'],
    [Role::Owner, '2 berichten wachten op antwoord', '7 pagina’s zonder meta-omschrijving'],
    [Role::Admin, '7 pagina’s zonder meta-omschrijving', 'Contactformulier: 1 verzending mislukt'],
]);

it('marks every block that shows no data of the site yet as an example', function (Role $role): void {
    expect(substr_count(startPageFor($role), '<span class="pil">Voorbeeld</span>'))->toBe(4)
        ->and(startPageFor($role))
        ->toContain('<p class="samenvatting"><span class="pil">Voorbeeld</span>')
        ->toContain('De blokken met het label Voorbeeld tonen nog geen gegevens van je site.')
        ->not->toContain('Laatst bijgewerkt')
        ->not->toContain('statistieken van je site');
})->with(Role::cases());

it('leaves out the example items of screens the editor does not open', function (): void {
    expect(startPageFor(Role::ContentManager, Role::Owner))
        ->toContain('Over ons staat al 6 dagen als concept')
        ->not->toContain('7 pagina’s zonder meta-omschrijving');
});

it('links to what is new below the menu, saying Nieuw while a version the editor did not see has news', function (): void {
    useReleaseNotes(['0.1.0' => releaseNote('2026-11-27'), '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht'])]);
    runningPackage('v0.2.0');
    $editor = Editor::factory()->sawWhatsNew('0.1.0')->create();
    $start = fn (): string => (string) $this->actingAs($editor, 'made-cms')->get('made-cms/start')->assertOk()->getContent();

    expect($start())->toContain('<a class="navitem" href="/made-cms/whats-new"><span class="merk" aria-hidden="true"></span>Wat is er nieuw<span class="badge" data-whats-new-news>Nieuw</span></a>');

    $this->actingAs($editor, 'made-cms')->get('made-cms/whats-new')->assertOk();

    expect($start())
        ->toContain('<a class="navitem" href="/made-cms/whats-new"><span class="merk" aria-hidden="true"></span>Wat is er nieuw</a>')
        ->not->toContain('class="badge"');
});

it('says nothing is new for a version that only fixes', function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02'), '0.2.1' => releaseNote('2026-12-09', fixed: ['menu' => 'Het menu bleef open.'])]);
    runningPackage('v0.2.1');

    expect(startPageFor(Role::Owner))
        ->toContain('Wat is er nieuw')
        ->not->toContain('class="badge"');
});

it('only links to the help of MADE when there is a help url', function (): void {
    expect(startPageFor(Role::Owner))->not->toContain('Hulp van MADE');

    config(['made-cms-package.mail.help_url' => 'https://made-foryou.nl/hulp']);

    expect(startPageFor(Role::Owner))
        ->toContain('Hulp van MADE')
        ->toContain('href="https://made-foryou.nl/hulp"');
});

it('speaks English when the launcher does', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    Carbon::setTestNow(Carbon::parse('2026-10-28 15:00'));

    expect(startPageFor(Role::SeoSpecialist))
        ->toContain('Good afternoon, Menno.')
        ->toContain('Wednesday 28 October')
        ->toContain('Your site')
        ->toContain('Pick up where you left off')
        ->toContain('<span class="pil">Example</span>')
        ->toContain('The blocks labelled Example show no data of your site yet.');
});

/**
 * Start for an editor who saw the notes up to a version, with 0.2.0 running: 0.1.0 and 0.2.0 both with news.
 */
function startWithNews(string $seen): string
{
    useReleaseNotes([
        '0.1.0' => releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']),
        '0.2.0' => [...releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']), 'announcement' => 'Vier nieuwe werklijsten.'],
    ]);
    runningPackage('v0.2.0');

    return (string) test()->actingAs(Editor::factory()->withRoles(Role::Owner)->sawWhatsNew($seen)->create(), 'made-cms')
        ->get('made-cms/start')
        ->assertOk()
        ->getContent();
}

it('announces news in a card below the welcome, with the version and its announcement', function (): void {
    $html = startWithNews('0.1.0');

    expect($html)
        ->toContain('<section class="nieuwkaart" aria-labelledby="made-cms-nieuwkaart-kop" data-whats-new-news>')
        ->toContain('Nieuw · versie 0.2.0</p>')
        ->toContain('<h2 id="made-cms-nieuwkaart-kop">Made CMS is bijgewerkt</h2>')
        ->toContain('<p class="nieuwkaart-aankondiging">Vier nieuwe werklijsten.</p>')
        ->toContain('<a class="knop stil" href="/made-cms/whats-new" data-whats-new-open>Lees wat er nieuw is</a>')
        ->toContain('<form method="POST" action="/made-cms/whats-new/seen" data-whats-new-dismiss>')
        ->toContain('aria-label="Melding sluiten"')
        ->and(strpos($html, 'class="welkom"'))->toBeLessThan((int) strpos($html, 'class="nieuwkaart"'))
        ->and(strpos($html, 'class="nieuwkaart"'))->toBeLessThan((int) strpos($html, 'class="aanslag"'));
});

it('shows no card once the editor saw the news, nor for a version that only fixes', function (): void {
    expect(startWithNews('0.2.0'))->not->toContain('nieuwkaart');

    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02'), '0.2.1' => releaseNote('2026-12-09', fixed: ['menu' => 'Het menu bleef open.'])]);
    runningPackage('v0.2.1');

    expect(startPageFor(Role::Owner))->not->toContain('nieuwkaart');
});

it('puts the pill before the link to the site in the header while there is news', function (): void {
    $html = startWithNews('0.1.0');

    expect($html)
        ->toContain('<a class="nieuwpil" href="/made-cms/whats-new" data-whats-new-open data-whats-new-news><span class="nieuwpil-streep" aria-hidden="true"></span>Wat is er nieuw</a>')
        ->and(strpos($html, 'class="nieuwpil"'))->toBeLessThan((int) strpos($html, 'Bekijk de site'))
        ->and(startWithNews('0.2.0'))->not->toContain('nieuwpil');
});

it('says at its foot which version this site runs since when, opening the panel also without news', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00'));

    $html = startWithNews('0.2.0');

    expect($html)
        ->toContain('<p class="voetnoot">Je werkt met Made CMS 0.2.0, bijgewerkt op 3 december. <a href="/made-cms/whats-new" data-whats-new-open>Wat is er nieuw</a></p>')
        ->toContain('<dialog class="nieuwpaneel"')
        ->toContain('whats-new.js');
});

it('says nothing about a version, and has no panel, without notes', function (): void {
    useReleaseNotes([]);

    expect(startPageFor(Role::Owner))
        ->not->toContain('Je werkt met Made CMS')
        ->not->toContain('nieuwpaneel')
        ->not->toContain('nieuwkaart');
});

it('no longer shows the example of an update among the points of the webmaster', function (): void {
    expect(startPageFor(Role::Webmaster))->not->toContain('Made CMS 1.4 is beschikbaar');
});

it('announces news in English when the launcher speaks it', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    expect(startWithNews('0.1.0'))
        ->toContain('New · version 0.2.0</p>')
        ->toContain('Made CMS was updated')
        ->toContain('Read what’s new')
        ->toContain('aria-label="Close this notice"')
        ->toContain('You work with Made CMS 0.2.0, updated on');
});

it('opens Nieuw bericht from the chip Nieuw bericht, for an editor who opens the news', function (Role $role): void {
    expect(startPageFor($role))
        ->toContain('<a class="chip maak" href="/made-cms/news/new"><span aria-hidden="true">+</span> Nieuw bericht</a>')
        ->not->toContain('Nieuwsbericht</a>');
})->with([Role::ContentManager, Role::Owner]);

it('offers no chip Nieuw bericht to an editor who does not open the news', function (): void {
    expect(startPageFor(Role::SeoSpecialist))->not->toContain('href="/made-cms/news/new"');
});

it('names the quick link to the news after the label the site gives its collection', function (Role $role): void {
    useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));

    expect(startPageFor($role))
        ->toContain('<a class="snel" href="/made-cms/news">Blog<span class="pijl">')
        ->toContain('<span aria-hidden="true">+</span> Nieuw bericht</a>');
})->with([Role::ContentManager, Role::Owner]);
