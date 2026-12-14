<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Tag;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
});

function pagesScreen(Role $role = Role::ContentManager): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/pages')
        ->assertOk()
        ->getContent();
}

/**
 * The row of a page in the tree, from its opening tag to its end.
 */
function rowOf(string $html, Page $page): string
{
    return str($html)->after('data-page="'.$page->id.'"')->before('</li>')->value();
}

it('opens the pages screen at its own address', function (): void {
    expect(route('made-cms-package.screens.pages', [], false))->toBe('/made-cms/pages');
});

it('opens for every role, because every role opens the pages screen', function (Role $role): void {
    expect(pagesScreen($role))->toContain('<h1 id="made-cms-titel">Pagina’s</h1>')
        ->not->toContain('wordt nog gebouwd');
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/pages')->assertRedirect(route('made-cms-package.login'));
});

it('is never stored by a cache, framed or indexed', function (): void {
    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/pages')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('introduces the screen and links to a new page', function (): void {
    expect(pagesScreen())
        ->toContain('Alles wat je site aan pagina’s heeft, per menu.')
        ->toContain('<a class="knop" href="/made-cms/pages/new">Nieuwe pagina</a>')
        ->toContain('Je site heeft nog geen pagina’s.');
});

it('lists the pages in the order of the menu, the pages under a page indented below it', function (): void {
    $about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);
    Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

    $html = pagesScreen();

    expect($html)->toContain('<li class="boomrij concept" data-diepte="1" data-page="'.$team->id.'" id="made-cms-rij-main-'.$team->id.'" data-parent="'.$about->id.'" data-depth="1" data-move="/made-cms/pages/'.$team->id.'/position">')
        ->and(strpos($html, '>Home</a>'))->toBeLessThan(strpos($html, '>Over ons</a>'))
        ->and(strpos($html, '>Over ons</a>'))->toBeLessThan(strpos($html, '>Team</a>'))
        ->and($html)->toContain('<span class="boomrij-pad" title="/over-ons/team">…/team</span>');
});

it('opens the overview of a page from its name and the edit shell from Bewerken', function (): void {
    $team = Page::factory()->atPosition(0)->at('/team')->create(['title' => 'Team']);

    $html = pagesScreen();

    expect($html)->toContain('<a class="boomrij-naam" href="/made-cms/pages/'.$team->id.'">Team</a>')
        ->toContain('<a class="actie klein met-icoon" href="/made-cms/pages/'.$team->id.'/edit" aria-label="Team bewerken op de site">Bewerken<svg')
        ->not->toContain('>Overzicht</a>');
});

it('gives every page but the home page a grip and the buttons that move it', function (): void {
    $home = Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home']);
    $about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);

    $html = pagesScreen();
    $homeRow = str($html)->after('data-page="'.$home->id.'"')->before('</li>')->value();
    $aboutRow = str($html)->after('data-page="'.$about->id.'"')->before('</li>')->value();

    expect($html)->toContain('<li class="boomrij concept" data-page="'.$home->id.'" id="made-cms-rij-main-'.$home->id.'" data-parent="" data-depth="0" data-home="">')
        ->and($homeRow)->not->toContain('class="greep"')->not->toContain('data-move-to')
        ->and($aboutRow)->toContain('<span class="greep" aria-hidden="true">')
        ->toContain('role="group" aria-label="Over ons verplaatsen"')
        ->toContain('data-move-to="up" aria-label="Over ons een plek omhoog"')
        ->toContain('data-move-to="down" aria-label="Over ons een plek omlaag"')
        ->toContain('data-move-to="indent" aria-label="Over ons onder de vorige pagina hangen"')
        ->toContain('data-move-to="outdent" aria-label="Over ons een niveau omhoog"');
});

describe('collapsing the tree', function (): void {
    /**
     * A site of twenty pages: Over ons with Team (with Jeugd under it) and Geschiedenis under it, Jeugd and
     * Geschiedenis asking for attention, and fifteen pages at the top.
     *
     * @return array{about: Page, team: Page, youth: Page}
     */
    function bigSite(): array
    {
        Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home']);
        $about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);
        $team = Page::factory()->under($about)->atPosition(0)->at('/over-ons/team')->create(['title' => 'Team']);
        $youth = Page::factory()->under($team)->atPosition(0)->published()->withStrips([storedStrip()])->at('/over-ons/team/jeugd')->create(['title' => 'Jeugd']);
        Page::factory()->under($about)->atPosition(1)->published()->withStrips([storedStrip()])->at('/over-ons/geschiedenis')->create(['title' => 'Geschiedenis']);

        foreach (range(1, 15) as $number) {
            Page::factory()->atPosition(1 + $number)->at('/pagina-'.$number)->create(['title' => 'Pagina '.$number]);
        }

        return ['about' => $about, 'team' => $team, 'youth' => $youth];
    }

    it('starts collapsed from twenty pages: the pages under a page hidden, its button to expand them', function (): void {
        ['about' => $about, 'team' => $team, 'youth' => $youth] = bigSite();

        $html = pagesScreen();

        expect($html)->toContain('data-page="'.$about->id.'" id="made-cms-rij-main-'.$about->id.'" data-parent="" data-depth="0" data-move="/made-cms/pages/'.$about->id.'/position">')
            ->toContain('data-page="'.$team->id.'" id="made-cms-rij-main-'.$team->id.'" data-parent="'.$about->id.'" hidden="" data-depth="1" data-move="/made-cms/pages/'.$team->id.'/position">')
            ->toContain('data-page="'.$youth->id.'" id="made-cms-rij-main-'.$youth->id.'" data-parent="'.$team->id.'" hidden="" data-depth="2" data-move="/made-cms/pages/'.$youth->id.'/position">')
            ->and(rowOf($html, $about))->toContain('<button type="button" class="boomklap" data-tree-toggle aria-expanded="false" aria-label="Pagina’s onder Over ons uitklappen" data-label-expand="Pagina’s onder Over ons uitklappen" data-label-collapse="Pagina’s onder Over ons inklappen" hidden>');
    });

    it('says on a page how many pages hang under it and how many of those ask for attention, at every level', function (): void {
        ['about' => $about, 'team' => $team, 'youth' => $youth] = bigSite();

        $html = pagesScreen();

        expect(rowOf($html, $about))->toContain('<span class="boomrij-eronder">3 pagina’s eronder</span>')
            ->toContain('<span class="boomrij-aandacht-eronder"><span class="boomrij-stip" aria-hidden="true"></span>2 eronder vragen aandacht</span>')
            ->and(rowOf($html, $team))->toContain('<span class="boomrij-eronder">1 pagina eronder</span>')
            ->toContain('<span class="boomrij-aandacht-eronder"><span class="boomrij-stip" aria-hidden="true"></span>1 eronder vraagt aandacht</span>')
            ->and(rowOf($html, $youth))->not->toContain('boomrij-eronder')
            ->not->toContain('boomrij-aandacht-eronder')
            ->not->toContain('data-tree-toggle');
    });

    it('offers to expand everything on a collapsed tree', function (): void {
        bigSite();

        expect(pagesScreen())->toContain('<button type="button" class="tekstlink klein" data-tree-all data-label-expand="Alles uitklappen" data-label-collapse="Alles inklappen" hidden>Alles uitklappen</button>');
    });

    it('stands open below twenty pages, with the buttons to collapse', function (): void {
        Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home']);
        $about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons']);
        $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team']);

        $html = pagesScreen();

        expect($html)->toContain('data-page="'.$about->id.'" id="made-cms-rij-main-'.$about->id.'" data-parent="" data-depth="0" data-move="/made-cms/pages/'.$about->id.'/position">')
            ->toContain('data-page="'.$team->id.'" id="made-cms-rij-main-'.$team->id.'" data-parent="'.$about->id.'" data-depth="1" data-move="/made-cms/pages/'.$team->id.'/position">')
            ->toContain('data-tree-toggle aria-expanded="true" aria-label="Pagina’s onder Over ons inklappen"')
            ->toContain('data-tree-all data-label-expand="Alles uitklappen" data-label-collapse="Alles inklappen" hidden>Alles inklappen</button>');
    });

    it('has nothing to collapse when no page hangs under another', function (): void {
        Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home']);
        Page::factory()->atPosition(1)->at('/contact')->create(['title' => 'Contact']);

        expect(pagesScreen())->not->toContain('data-tree-toggle')
            ->not->toContain('data-tree-all');
    });

    it('shortens the address of a page under another to its own part, the whole address beside it', function (): void {
        ['team' => $team] = bigSite();

        expect(rowOf(pagesScreen(), $team))->toContain('<span class="boomrij-pad" title="/over-ons/team">…/team</span>');
    });

    it('collapses nothing while it searches or filters, and shows whole addresses', function (string $query): void {
        ['about' => $about, 'team' => $team] = bigSite();

        $html = (string) test()->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages'.$query)->assertOk()->getContent();

        expect($html)->not->toContain('data-tree-toggle')
            ->not->toContain('data-tree-all')
            ->not->toContain('" hidden="" data-depth')
            ->and(rowOf($html, $team))->toContain('<span class="boomrij-pad">/over-ons/team</span>')
            ->not->toContain('boomrij-eronder');
    })->with([
        'search' => ['?q=team'],
        'filter' => ['?filter=draft'],
    ]);
});

it('tells how to move a page and hands the tree what it needs to move one', function (): void {
    Page::factory()->at('/')->create(['title' => 'Home']);

    $html = pagesScreen();
    $config = json_decode(htmlspecialchars_decode(str($html)->after('data-pages data-config="')->before('"')->value()), true);

    expect($html)->toContain('Volgt de opbouw van je site. Sleep een pagina om de volgorde te veranderen, of naar rechts om hem onder een andere te hangen.')
        ->toContain('<div class="boom-meldplek" role="status" data-slot="tree-notice"></div>')
        ->toContain('<p class="sr-only" aria-live="polite" data-slot="tree-announce"></p>')
        ->toMatch('#<script type="module" src="[^"]*/pages\.js[^"]*"#')
        ->and($config)->toMatchArray(['depth' => 3])
        ->and($config['csrf_token'])->toBeString()->not->toBe('')
        ->and($config['texts'])->toHaveKeys(['moved', 'moved_under', 'moved_top', 'place_top', 'place_under', 'too_deep', 'failed', 'expired']);
});

it('tells per page what still needs doing', function (): void {
    Page::factory()->atPosition(0)->published()->withMeta(null, 'Omschrijving.')->withStrips([storedStrip()])->withDraft([])->at('/a')->create(['title' => 'Gewijzigd', 'draft_started_at' => null]);
    Page::factory()->atPosition(1)->at('/b')->create(['title' => 'Leeg']);
    Page::factory()->atPosition(2)->withDraft([storedStrip()])->at('/c')->create(['title' => 'Bijna']);
    Page::factory()->atPosition(3)->published()->withMeta(null, 'Omschrijving.')->withStrips([storedStrip()])->inMenu(false)->at('/d')->create(['title' => 'Verborgen']);

    expect(pagesScreen())
        ->toContain('<span class="status live">Live</span>')
        ->toContain('<span class="boomrij-noot">wijzigingen in concept</span>')
        ->toContain('<span class="boomrij-noot">nog leeg, nooit gepubliceerd</span>')
        ->toContain('<span class="boomrij-noot">nog niet gepubliceerd</span>')
        ->toContain('<span class="boomrij-noot"></span>')
        ->toContain('<span class="boomrij-menus"><span aria-hidden="true">· </span>niet in het hoofdmenu</span>');
});

it('names a hidden page hidden and says it is out of the menu and the sitemap, a hidden draft a draft', function (): void {
    $privacy = Page::factory()->atPosition(0)->published()->hidden()->withStrips([storedStrip()])->at('/privacy')->create(['title' => 'Privacy']);
    $thanks = Page::factory()->atPosition(1)->published()->hidden()->withStrips([storedStrip()])->withDraft([])->at('/bedankt')->create(['title' => 'Bedankt', 'draft_started_at' => null]);
    $youth = Page::factory()->atPosition(2)->hidden()->at('/jeugd')->create(['title' => 'Jeugd']);

    $html = pagesScreen();

    expect(rowOf($html, $privacy))->toContain('<span class="boomrij-noot">niet in menu en sitemap</span>')
        ->toContain('<span class="status">Verborgen</span>')
        ->and(rowOf($html, $thanks))->toContain('<span class="boomrij-noot">wijzigingen in concept, niet in menu en sitemap</span>')
        ->toContain('<span class="status">Verborgen</span>')
        ->and(rowOf($html, $youth))->toContain('<span class="boomrij-noot">nog leeg, nooit gepubliceerd, verborgen</span>')
        ->toContain('<span class="status">Concept</span>')
        ->and(substr_count($html, '<span class="status">Verborgen</span>'))->toBe(2);
});

it('lists the deleted pages with the address they get back', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    DeletePage::run($page);

    expect(pagesScreen())
        ->toContain('Verwijderde pagina’s')
        ->toContain('Tot 30 dagen na het verwijderen zet je een pagina terug')
        ->toContain('action="/made-cms/pages/'.$page->id.'/restore"')
        ->toContain('/over-ons');
});

it('leaves out the deleted pages when there are none', function (): void {
    expect(pagesScreen())->not->toContain('id="made-cms-verwijderd"');
});

it('says in the deleted pages why a page was not restored, also once nothing is left to restore', function (): void {
    $this->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['restore' => 'Over ons is al teruggezet.']))]);

    $html = pagesScreen();

    expect($html)->toContain('<h2 id="made-cms-verwijderd">Verwijderde pagina’s</h2>')
        ->toContain('<p class="bericht fout" role="alert">Over ons is al teruggezet.</p>')
        ->and(strpos($html, 'Over ons is al teruggezet.'))->toBeGreaterThan(strpos($html, 'id="made-cms-verwijderd"'));
});

it('leaves a deleted article to the news screen', function (): void {
    useCollections();
    $article = Page::factory()->article(newsOverview())->at('/nieuws/weg')->create(['title' => 'Weg']);
    DeletePage::run($article);

    expect(pagesScreen())->not->toContain('id="made-cms-verwijderd"')
        ->not->toContain('/made-cms/pages/'.$article->id.'/restore');
});

it('lists the overview and the pages under the site in the menu, the overview as current', function (): void {
    $home = Page::factory()->at('/')->create(['title' => 'Home']);

    $html = pagesScreen();

    expect($html)->toContain('href="/made-cms/pages" aria-current="page"')
        ->toContain('href="/made-cms/pages/'.$home->id.'"><span class="merk" aria-hidden="true"></span>Home</a>')
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);
});

it('speaks English when the launcher locale is English', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    Page::factory()->at('/')->create(['title' => 'Home']);

    expect(pagesScreen())->toContain('<h1 id="made-cms-titel">Pages</h1>')
        ->toContain('New page')
        ->toContain('The structure of your site is at the main menu')
        ->toContain('<span class="status">Draft</span>');
});

describe('the row of a page', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-11-23 14:00:00'));
    });

    it('marks a page that asks for attention with a dot and says what first', function (): void {
        Page::factory()->published()->withStrips([storedStrip()])->inMenu(false)->at('/teams')->create(['title' => 'Onze teams']);

        expect(pagesScreen())->toContain('<span class="boomrij-noot"><span class="boomrij-stip" aria-hidden="true"></span><span class="sr-only">Vraagt aandacht: </span>omschrijving leeg</span>');
    });

    it('says on the row that the description is longer than Google shows', function (): void {
        Page::factory()->published()->withStrips([storedStrip()])->withMeta(null, str_repeat('a', 156))->at('/teams')->create(['title' => 'Onze teams']);

        expect(pagesScreen())->toContain('<span class="sr-only">Vraagt aandacht: </span>omschrijving te lang</span>')
            ->toContain('<span class="standkaart-sub">omschrijving te lang</span>');
    });

    it('says on the row that another page has the same title in Google', function (): void {
        Page::factory()->published()->withStrips([storedStrip()])->withMeta('Contact', 'Bel of mail ons.')->at('/contact')->create(['title' => 'Contact']);
        Page::factory()->published()->withStrips([storedStrip()])->withMeta('Contact', 'Word lid.')->at('/lid-worden')->create(['title' => 'Lid worden']);

        expect(pagesScreen())->toContain('<span class="sr-only">Vraagt aandacht: </span>titel dubbel</span>')
            ->toContain('<span class="standkaart-sub">titel dubbel</span>');
    });

    it('says on the row that a link is broken', function (): void {
        useStripTypes();
        $page = Page::factory()->published()->withStrips([storedStrip('hero', ['kop' => 'Competitie'], id: 'c')])
            ->withMeta('Onze teams', 'Alle teams.')->at('/teams')->create(['title' => 'Onze teams']);
        LinkUsage::factory()->create([
            'page_id' => $page->id,
            'strip_id' => 'c',
            'link_id' => Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::NotFound, status: 404, failures: 2)->create()->id,
        ]);

        expect(pagesScreen())->toContain('<span class="sr-only">Vraagt aandacht: </span>1 gebroken link</span>')
            ->toContain('<span class="standkaart-sub">gebroken links</span>');
    });

    it('says on the row how many times the strips give an h1', function (): void {
        app()->instance(StripTypes::class, new StripTypes([new InlineStripType('kop', [Heading::make('kop')->tag('h1')], 'Kop')]));
        Page::factory()->published()->withMeta(null, 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('kop', ['kop' => 'Onze teams']), storedStrip('kop', ['kop' => 'Jeugd'])])
            ->create(['title' => 'Onze teams']);

        expect(pagesScreen())->toContain('<span class="sr-only">Vraagt aandacht: </span>2 keer een H1</span>')
            ->toContain('<span class="standkaart-sub">meer dan één H1</span>');
    });

    it('says on the row how many photos have no alt text', function (): void {
        useStripTypes();
        Storage::fake('public', ['url' => 'https://cdn.example.com']);
        $page = Page::factory()->published()->withMeta(null, 'Alle teams.')->at('/teams')
            ->withStrips([storedStrip('hero', ['foto' => Media::factory()->create()->id]), storedStrip('hero', ['foto' => Media::factory()->create()->id])])
            ->create(['title' => 'Onze teams']);
        SyncMediaUsage::run($page);

        expect(pagesScreen())->toContain('<span class="sr-only">Vraagt aandacht: </span>2 foto’s zonder alt-tekst</span>')
            ->toContain('<span class="standkaart-sub">foto’s zonder alt-tekst</span>');
    });

    it('gives no dot to a page that asks for nothing, nor to one that is only empty', function (): void {
        Page::factory()->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->at('/')->create(['title' => 'Home']);
        Page::factory()->atPosition(1)->at('/jeugd')->create(['title' => 'Jeugd']);

        expect(pagesScreen())->not->toContain('boomrij-stip')
            ->toContain('<span class="boomrij-noot">nog leeg, nooit gepubliceerd</span>');
    });

    it('says since when a published page has a draft', function (): void {
        Page::factory()->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])
            ->draftSince(CarbonImmutable::parse('2026-11-22 16:12:00'))
            ->at('/over-ons')->create(['title' => 'Over ons']);

        expect(pagesScreen())->toContain('<span class="boomrij-noot">concept sinds gisteren</span>');
    });

    it('says how long a draft that stays open too long is open, instead of since when', function (): void {
        Page::factory()->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])
            ->draftSince(CarbonImmutable::parse('2026-11-17 09:00:00'))
            ->at('/over-ons')->create(['title' => 'Over ons']);

        expect(pagesScreen())->toContain('<span class="sr-only">Vraagt aandacht: </span>concept staat al 6 dagen open</span>')
            ->not->toContain('concept sinds');
    });

    it('says there are changes in the draft when it is not known since when', function (): void {
        Page::factory()->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->create(['title' => 'Over ons', 'draft_strips' => []]);

        expect(pagesScreen())->toContain('<span class="boomrij-noot">wijzigingen in concept</span>');
    });

    it('says when a page changed last and who did it', function (): void {
        $editor = Editor::factory()->create(['name' => 'Menno']);
        Page::factory()->at('/')->create(['updated_at' => CarbonImmutable::parse('2026-10-20 10:00:00'), 'updated_by' => $editor->id]);
        Page::factory()->atPosition(1)->at('/jeugd')->create(['updated_at' => CarbonImmutable::parse('2026-11-23 09:00:00')]);
        Page::factory()->atPosition(2)->at('/privacy')->create(['updated_at' => CarbonImmutable::parse('2024-03-12 10:00:00')]);

        expect(pagesScreen())
            ->toContain('<span class="boomrij-datum"><span class="sr-only">gewijzigd </span>20 okt · Menno</span>')
            ->toContain('<span class="boomrij-datum"><span class="sr-only">gewijzigd </span>vandaag</span>')
            ->toContain('<span class="boomrij-datum"><span class="sr-only">gewijzigd </span>12 mrt 2024</span>');
    });

    it('leaves out the name of an editor who is gone', function (): void {
        $editor = Editor::factory()->create(['name' => 'Muriël']);
        Page::factory()->at('/')->create(['updated_at' => CarbonImmutable::parse('2026-10-20 10:00:00'), 'updated_by' => $editor->id]);
        $editor->delete();

        expect(pagesScreen())->toContain('<span class="sr-only">gewijzigd </span>20 okt</span>')
            ->not->toContain('Muriël');
    });
});

describe('the state of the site', function (): void {
    /**
     * The four cards of the screen as their number, text and line under it.
     *
     * @return list<string>
     */
    function stateCards(string $html): array
    {
        preg_match_all('~<div class="standkaart[^"]*">\s*<span class="standkaart-getal">(.*?)</span>\s*<span class="standkaart-tekst">(.*?)</span>\s*<span class="standkaart-sub">(.*?)</span>~s', $html, $cards, PREG_SET_ORDER);

        return array_map(static fn (array $card): string => html_entity_decode($card[1].' '.$card[2].' · '.$card[3], ENT_QUOTES), $cards);
    }

    it('counts the live pages, the drafts, the pages that ask for attention and the hidden pages', function (): void {
        $home = Page::factory()->atPosition(0)->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->at('/')->create(['title' => 'Home']);
        Page::factory()->atPosition(1)->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])->at('/over-ons')->create(['title' => 'Over ons']);
        Page::factory()->atPosition(2)->published()->withMeta('Tafeltennis in Dordrecht: alle teams van jong tot oud, van de jeugd tot de eredivisie')->withStrips([storedStrip()])->at('/teams')->create(['title' => 'Onze teams']);
        Page::factory()->atPosition(3)->published()->withStrips([storedStrip()])->inMenu(false)->at('/locatie')->create(['title' => 'Locatie']);
        Page::factory()->atPosition(4)->at('/jeugd')->create(['title' => 'Jeugd']);
        Page::factory()->atPosition(5)->published()->hidden()->withStrips([storedStrip()])->at('/bedankt')->create(['title' => 'Bedankt']);
        Page::factory()->atPosition(6)->published()->hidden()->withStrips([storedStrip()])->at('/privacy')->create(['title' => 'Privacy']);

        expect(stateCards(pagesScreen()))->toBe([
            '4 pagina’s live · waarvan 3 in een menu',
            '2 met wijzigingen in concept · Over ons en Jeugd',
            '2 vragen aandacht · omschrijving leeg en titel te lang',
            '2 verborgen voor bezoekers · Bedankt en Privacy, bewust buiten menu en sitemap',
        ]);
    });

    it('names three pages and counts the others', function (): void {
        foreach (['Een', 'Twee', 'Drie', 'Vier', 'Vijf'] as $position => $title) {
            Page::factory()->atPosition($position)->at('/'.strtolower($title))->create(['title' => $title]);
        }

        expect(stateCards(pagesScreen())[1])->toBe('5 met wijzigingen in concept · Een, Twee, Drie en 2 andere');
    });

    it('says when there is nothing to count', function (): void {
        Page::factory()->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->at('/')->create(['title' => 'Home']);

        expect(stateCards(pagesScreen()))->toBe([
            '1 pagina live · waarvan 1 in een menu',
            '0 met wijzigingen in concept · alles is gepubliceerd',
            '0 vragen aandacht · alles staat er goed voor',
            '0 verborgen voor bezoekers · alles is zichtbaar',
        ]);
    });

    it('shows no cards on a site without pages', function (): void {
        expect(pagesScreen())->not->toContain('standkaart');
    });
});

describe('searching and filtering', function (): void {
    beforeEach(function (): void {
        $teams = Page::factory()->atPosition(0)->published()->withMeta(null, 'Alle teams.')->withStrips([storedStrip()])->at('/teams')->create(['title' => 'Onze teams']);
        Page::factory()->under($teams)->atPosition(0)->published()->withMeta(null, 'Het eerste.')->withStrips([storedStrip()])->at('/teams/merwestad-1')->create(['title' => 'Merwestad 1']);
        Page::factory()->atPosition(1)->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])->at('/over-ons')->create(['title' => 'Over ons']);
        Page::factory()->atPosition(2)->at('/jeugd')->create(['title' => 'Jeugd']);
        Page::factory()->atPosition(3)->published()->withStrips([storedStrip()])->at('/locatie')->create(['title' => 'Locatie']);
        Page::factory()->atPosition(4)->published()->hidden()->withStrips([storedStrip()])->at('/privacy')->create(['title' => 'Privacy']);
    });

    /**
     * The pages screen at an address of its own, as the editor of a role sees it.
     */
    function pagesScreenAt(string $query): string
    {
        return (string) test()->actingAs(Editor::factory()->create(), 'made-cms')
            ->get('made-cms/pages'.$query)
            ->assertOk()
            ->getContent();
    }

    /**
     * The names of every row on the screen, in their order.
     *
     * @return list<string>
     */
    function treeNames(string $html): array
    {
        preg_match_all('~<li class="boomrij[^"]*"[^>]*>.*?<a class="boomrij-naam"[^>]*>(.*?)</a>~s', $html, $rows);

        return $rows[1];
    }

    /**
     * The names in the flat list of the pages a search or a filter finds; none without that list.
     *
     * @return list<string>
     */
    function foundNames(string $html): array
    {
        if (! str_contains($html, '<ul class="boom" data-list="found">')) {
            return [];
        }

        return treeNames(str($html)->after('<ul class="boom" data-list="found">')->before('</ul>')->value());
    }

    /**
     * The window of a list of the search, from its summary to its end; empty when the screen has none.
     */
    function filterWindow(string $html, string $list): string
    {
        if (! str_contains($html, 'data-filter-popover="'.$list.'"')) {
            return '';
        }

        return str($html)->after('data-filter-popover="'.$list.'"')->before('</details>')->value();
    }

    /**
     * An option to tick in the window of a list, with its number of pages.
     */
    function filterOption(string $list, string $value, string $name, int $pages, bool $on = false): string
    {
        return '<label class="tagkeuze-optie"><input type="checkbox" id="made-cms-filter-'.$list.'-'.$value.'" name="'.$list.'[]" value="'.$value.'"'.($on ? ' checked' : '').'>'
            .'<span class="tagkeuze-naam">'.$name.'</span><span class="tagkeuze-aantal">'.$pages.'<span class="sr-only"> '.($pages === 1 ? 'pagina' : 'pagina’s').'</span></span></label>';
    }

    /**
     * A chip of what the search holds, with the address without it.
     */
    function filterChip(string $name, string $url): string
    {
        return '<a class="filterchip" href="'.e($url).'" aria-label="Filter '.$name.' weghalen" data-filter-link>'.$name.'<span aria-hidden="true">×</span></a>';
    }

    it('offers one form with a search field, which shows its pages without a script too', function (): void {
        expect(pagesScreenAt(''))
            ->toContain('<form class="paginazoek" method="get" action="/made-cms/pages" role="search" data-pages-filters>')
            ->toContain('<label class="sr-only" for="made-cms-pagina-zoek">Zoek een pagina</label>')
            ->toContain('name="q" value="" autocomplete="off" placeholder="Zoek op naam, adres of tag"')
            ->toContain('<noscript><button type="submit" class="knop klein">Toon</button></noscript>')
            ->toContain('<div class="paginafilters" role="group" aria-label="Filters" data-swap="filters">');
    });

    it('offers a window per list with every option and its pages over the whole site', function (): void {
        $html = pagesScreenAt('');

        expect(filterWindow($html, 'status'))
            ->toContain('<summary class="filter"><span data-swap="filter-label-status">Status</span>')
            ->toContain('role="group" aria-label="Filter op status"')
            ->toContain(filterOption('status', 'live', 'Live', 4))
            ->toContain(filterOption('status', 'draft', 'Concept', 1))
            ->toContain(filterOption('status', 'hidden', 'Verborgen', 1))
            ->toContain('<span class="tagkeuze-uitleg">Concept: nog nooit gepubliceerd.</span>')
            ->toContain('<button type="submit" class="knop klein" data-filter-done>Klaar</button>')
            ->and(filterWindow($html, 'menu'))
            ->toContain('<span data-swap="filter-label-menu">Menu</span>')
            ->toContain(filterOption('menu', 'main', 'Hoofdmenu', 6))
            ->toContain(filterOption('menu', 'no_menu', 'In geen menu', 0))
            ->toContain('<span class="tagkeuze-uitleg">Een pagina kan in meer menu’s staan.</span>')
            ->and(strpos($html, 'data-filter-popover="status"'))->toBeLessThan(strpos($html, 'data-filter-popover="menu"'));
    });

    it('leaves out the window Soort for a site of one kind of page, and Tags for a site without tags', function (): void {
        $html = pagesScreenAt('');

        expect(filterWindow($html, 'type'))->toBe('')
            ->and(filterWindow($html, 'tags'))->toBe('');
    });

    it('offers the kinds of page and the tags, a kind the site no longer has too', function (): void {
        usePageTypes();
        Page::query()->where('title', 'Onze teams')->update(['type' => 'team']);
        Page::query()->where('title', 'Locatie')->update(['type' => 'actie']);
        Page::factory()->atPosition(9)->at('/zomer')->withTags('Zomer', 'Actie')->create(['title' => 'Zomer']);
        Page::factory()->atPosition(10)->at('/winter')->withTags('Actie')->create(['title' => 'Winter']);
        $actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();
        $zomer = Tag::query()->named(TagName::fromString('Zomer'))->firstOrFail();
        $html = pagesScreenAt('');

        expect(filterWindow($html, 'type'))
            ->toContain('<span data-swap="filter-label-type">Soort</span>')
            ->toContain(filterOption('type', 'no_type', 'Gewone pagina', 6))
            ->toContain(filterOption('type', 'landing', 'Landing Page', 0))
            ->toContain(filterOption('type', 'team', 'Teampagina', 1))
            ->toContain(filterOption('type', 'actie', 'actie · niet meer gedefinieerd', 1))
            ->not->toContain('tagkeuze-uitleg')
            ->and(filterWindow($html, 'tags'))
            ->toContain(filterOption('tags', (string) $actie->id, 'Actie', 2))
            ->toContain(filterOption('tags', (string) $zomer->id, 'Zomer', 1))
            ->toContain('<a class="tekstlink klein" href="/made-cms/pages/tags">Tags beheren</a>')
            ->and(strpos($html, 'data-filter-popover="type"'))->toBeLessThan(strpos($html, 'data-filter-popover="tags"'));
    });

    it('offers the switches with their pages over the whole site', function (): void {
        expect(pagesScreenAt(''))
            ->toContain('<label class="filter filterschakel"><input type="checkbox" name="attention" value="1"><span class="filter-bol" aria-hidden="true"></span>Vraagt aandacht <span class="filter-aantal">1</span></label>')
            ->toContain('<label class="filter filterschakel"><input type="checkbox" name="changes" value="1">Wijzigingen in concept <span class="filter-aantal">2</span></label>');
    });

    it('names a list by what is ticked in it: its fixed words small, the names of the site as they are', function (string $query, string $list, string $label): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);

        expect(pagesScreenAt($query))->toContain('<span data-swap="filter-label-'.$list.'">'.$label.'</span>');
    })->with([
        'one status' => ['?status[]=live', 'status', 'Status: live'],
        'two statuses' => ['?status[]=live&status[]=hidden', 'status', 'Status: 2 gekozen'],
        'the main menu' => ['?menu[]=main', 'menu', 'Menu: hoofdmenu'],
        'a menu of the site' => ['?menu[]=footer', 'menu', 'Menu: Footermenu'],
        'no menu' => ['?menu[]=no_menu', 'menu', 'Menu: in geen menu'],
    ]);

    it('ticks what the address holds and leaves the counts of the whole site', function (): void {
        $html = pagesScreenAt('?status[]=hidden&q=privacy');

        expect(filterWindow($html, 'status'))
            ->toContain(filterOption('status', 'hidden', 'Verborgen', 1, on: true))
            ->toContain(filterOption('status', 'live', 'Live', 4))
            ->and($html)->toContain('name="q" value="privacy"');
    });

    it('shows only the pages with something to publish for the filter of before, with its switch on', function (): void {
        $html = pagesScreenAt('?filter=draft');

        expect(foundNames($html))->toBe(['Over ons', 'Jeugd'])
            ->and($html)->toContain('<input type="checkbox" name="changes" value="1" checked>');
    });

    it('shows a chip for everything the search holds, each with the address without it', function (): void {
        $html = pagesScreenAt('?q=team&status[]=live&attention=1&changes=1');

        expect($html)->toContain('<ul class="filterchips" aria-label="Actieve filters">')
            ->toContain(filterChip('Live', '/made-cms/pages?q=team&attention=1&changes=1'))
            ->toContain(filterChip('Vraagt aandacht', '/made-cms/pages?q=team&status%5B%5D=live&changes=1'))
            ->toContain(filterChip('Wijzigingen in concept', '/made-cms/pages?q=team&status%5B%5D=live&attention=1'))
            ->toContain(filterChip('“team”', '/made-cms/pages?status%5B%5D=live&attention=1&changes=1'))
            ->toContain('<a class="tekstlink klein" href="/made-cms/pages" data-filter-link>Wis filters</a>')
            ->and(strpos($html, 'aria-label="Filter Live weghalen"'))->toBeLessThan(strpos($html, 'aria-label="Filter Vraagt aandacht weghalen"'))
            ->and(strpos($html, 'aria-label="Filter Wijzigingen in concept weghalen"'))->toBeLessThan(strpos($html, 'aria-label="Filter “team” weghalen"'));
    });

    it('names a chip of a menu and of a tag', function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
        Page::factory()->atPosition(9)->at('/zomer')->withTags('Zomer')->create(['title' => 'Zomer']);
        $zomer = Tag::query()->named(TagName::fromString('Zomer'))->firstOrFail();

        expect(pagesScreenAt('?menu[]=footer&menu[]=no_menu&tags[]='.$zomer->id))
            ->toContain(filterChip('Footermenu', '/made-cms/pages?menu%5B%5D=no_menu&tags%5B%5D='.$zomer->id))
            ->toContain(filterChip('In geen menu', '/made-cms/pages?menu%5B%5D=footer&tags%5B%5D='.$zomer->id))
            ->toContain(filterChip('tag: Zomer', '/made-cms/pages?menu%5B%5D=footer&menu%5B%5D=no_menu'));
    });

    it('says how many of the pages it shows, and only to a screen reader when it shows them all', function (): void {
        expect(pagesScreenAt('?filter=draft'))->toContain('<p class="filterstand-aantal" data-slot="pages-found">2 van 6 pagina’s</p>')
            ->and(pagesScreenAt(''))->toContain('<p class="sr-only" data-slot="pages-found">Alle 6 pagina’s</p>')
            ->not->toContain('class="filterchips"')
            ->not->toContain('data-filter-link>Wis filters');
    });

    it('hands the script the address of what it shows, as the server reads it', function (): void {
        expect(pagesScreenAt('?filter=live&menu[]=bestaatniet&q=+team+'))
            ->toContain('<div class="paginalijst" data-swap="list" data-address="/made-cms/pages?q=team&amp;status%5B%5D=live">');
    });

    it('shows a page found by its address in a flat list with its whole address, without the page above it', function (): void {
        $html = pagesScreenAt('?q=MERWESTAD');

        expect(foundNames($html))->toBe(['Merwestad 1'])
            ->and($html)->toContain('<span class="boomrij-pad">/teams/merwestad-1</span>');
    });

    it('finds the pages that answer to the search and every list at once', function (): void {
        $html = pagesScreenAt('?q=team&status[]=live&status[]=draft');

        expect($html)->toContain('name="q" value="team"')
            ->and(foundNames($html))->toBe(['Onze teams', 'Merwestad 1']);
    });

    it('shows what it finds in one flat list over the whole site, without the blocks, that moves nothing', function (): void {
        $html = pagesScreenAt('?filter=live');

        expect(foundNames($html))->toBe(['Onze teams', 'Merwestad 1', 'Over ons', 'Locatie'])
            ->and($html)->toContain('<span class="menublok-naam" id="made-cms-gevonden-naam">Gevonden in de hele site</span>')
            ->toContain('<span class="menublok-aantal">4<span class="sr-only"> pagina’s</span></span>')
            ->toContain('<p class="menublok-hint">Het adres laat zien waar een pagina hangt. Volgorde veranderen kan zonder filters.</p>')
            ->not->toContain('data-block=')
            ->not->toMatch('~ data-tree[\s>]~')
            ->not->toContain('data-move=')
            ->not->toContain('class="greep"')
            ->not->toContain('data-move-to=')
            ->not->toContain('Sleep een pagina');
    });

    it('names the menus of a page it finds, or says it is in none', function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
        $location = Page::query()->where('title', 'Locatie')->firstOrFail();
        $location->menuItems()->create(['menu' => 'footer', 'position' => 0]);
        $thanks = Page::factory()->atPosition(5)->published()->inMenu(false)->withStrips([storedStrip()])->at('/bedankt')->create(['title' => 'Bedankt']);
        $html = pagesScreenAt('?filter=live');

        expect(rowOf($html, $location))->toContain('<span class="boomrij-menus"><span aria-hidden="true">· </span>in het hoofdmenu en Footermenu</span>')
            ->and(rowOf($html, $thanks))->toContain('<span class="boomrij-menus"><span aria-hidden="true">· </span>in geen menu</span>');
    });

    it('says when nothing is found, with a way to clear the filters', function (): void {
        $html = pagesScreenAt('?q=zwembad');

        expect(treeNames($html))->toBe([])
            ->and($html)->toContain('<strong>Geen pagina’s met deze filters.</strong>')
            ->toContain('Er is geen pagina waar alles tegelijk voor geldt. Haal een filter weg, of begin opnieuw.')
            ->toContain('<a class="tekstlink" href="/made-cms/pages" data-filter-link>Wis filters</a>')
            ->toContain(filterChip('“zwembad”', '/made-cms/pages'))
            ->not->toContain('Je site heeft nog geen pagina’s');
    });

    it('never refuses its address: what it does not know is left out', function (string $query): void {
        $html = pagesScreenAt($query);

        expect(treeNames($html))->toHaveCount(6)
            ->and($html)->not->toContain('class="filterchips"');
    })->with([
        'lists' => ['?q[]=team&filter[]=draft'],
        'unknown filter' => ['?filter=zwembad'],
        'blank search' => ['?q=%20%20'],
        'unknown status' => ['?status=zwembad'],
        'no key of a menu' => ['?menu[]=Footer!'],
        'a menu the site does not name' => ['?menu[]=bestaatniet'],
        'a type the site does not have' => ['?type[]=actiepagina'],
        'a nested list' => ['?type[][]=team'],
        'no tag' => ['?tags[]=abc'],
        'a tag nobody has' => ['?tags[]=999999'],
        'a switch that is no switch' => ['?attention=ja'],
    ]);

    it('asks the database the same, however many pages the site has', function (): void {
        noteRunningVersion();

        $queries = 0;
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });
        $count = function () use (&$queries): int {
            $queries = 0;
            pagesScreenAt('');

            return $queries;
        };

        Page::query()->where('title', 'Over ons')->update(['updated_by' => Editor::factory()->create()->id]);
        $few = $count();
        Page::factory()->count(12)->sequence(fn ($sequence) => ['position' => 10 + $sequence->index])
            ->published()->withStrips([storedStrip()])
            ->state(fn () => ['updated_by' => Editor::factory()->create()->id])
            ->create()
            ->each(fn (Page $page) => $page->route()->create(['path' => '/extra-'.$page->id]));

        expect($count())->toBe($few);
    });

    it('asks the database no more with every list and switch in use', function (): void {
        noteRunningVersion();
        Page::factory()->atPosition(9)->at('/zomer')->withTags('Zomer')->create(['title' => 'Zomer']);
        $zomer = Tag::query()->named(TagName::fromString('Zomer'))->firstOrFail();

        $queries = 0;
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });

        pagesScreenAt('');
        $plain = $queries;
        $queries = 0;
        pagesScreenAt('?q=e&status[]=live&menu[]=main&type[]=no_type&tags[]='.$zomer->id.'&attention=1&changes=1');

        expect($queries)->toBe($plain);
    });
});

it('says that news items are not in the list, with the way to them for whoever opens them', function (): void {
    Page::factory()->at('/')->create(['title' => 'Home']);

    expect(pagesScreen(Role::ContentManager))
        ->toContain('<p class="paginanieuws">Nieuwsberichten staan niet in deze lijst: die horen bij de verzameling Nieuws en krijgen vanzelf hun plek op de site. <a href="/made-cms/news">Naar Nieuws</a></p>')
        ->and(pagesScreen(Role::SeoSpecialist))
        ->toContain('<p class="paginanieuws">Nieuwsberichten staan niet in deze lijst: die horen bij de verzameling Nieuws en krijgen vanzelf hun plek op de site.</p>');
});

describe('the menus of the site', function (): void {
    beforeEach(function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);

        $this->home = Page::factory()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
        $this->about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
        $this->team = Page::factory()->under($this->about)->atPosition(0)->at('/over-ons/team')->create(['title' => 'Team', 'slug' => 'team']);
        $this->contact = Page::factory()->atPosition(2)->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
        $this->join = Page::factory()->atPosition(3)->inMenu(false)->inOtherMenu('footer', 1)->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
        $this->privacy = Page::factory()->atPosition(4)->inMenu(false)->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);
    });

    /**
     * The block of a menu on the pages screen, from its opening tag to its end.
     */
    function blockOf(string $html, string $id): string
    {
        return str($html)->after('<section class="menublok" id="'.$id.'"')->before('</section>')->value();
    }

    /**
     * The names in a block, in its order.
     *
     * @return list<string>
     */
    function blockNames(string $block): array
    {
        preg_match_all('~<a class="boomrij-naam"[^>]*>(.*?)</a>~', $block, $names);

        return $names[1];
    }

    it('shows the main menu with the whole tree, each other menu in its own order and the pages in no menu', function (): void {
        $html = pagesScreen();

        expect(strpos($html, 'id="made-cms-blok-main"'))->toBeLessThan(strpos($html, 'id="made-cms-blok-footer"'))
            ->and(strpos($html, 'id="made-cms-blok-footer"'))->toBeLessThan(strpos($html, 'id="made-cms-blok-top-bar"'))
            ->and(strpos($html, 'id="made-cms-blok-top-bar"'))->toBeLessThan(strpos($html, 'id="made-cms-geen-menu"'))
            ->and(blockNames(blockOf($html, 'made-cms-blok-main')))->toBe(['Home', 'Over ons', 'Team', 'Contact', 'Lid worden', 'Privacy'])
            ->and(blockNames(blockOf($html, 'made-cms-blok-footer')))->toBe(['Contact', 'Lid worden'])
            ->and(blockNames(blockOf($html, 'made-cms-blok-top-bar')))->toBe([])
            ->and(blockNames(blockOf($html, 'made-cms-geen-menu')))->toBe(['Privacy']);
    });

    it('names each block with the number of pages in its menu and says what it is for', function (): void {
        $html = pagesScreen();

        expect(blockOf($html, 'made-cms-blok-main'))
            ->toContain('<span class="menublok-naam" id="made-cms-blok-main-naam">Hoofdmenu</span>')
            ->toContain('<span class="menublok-aantal">4<span class="sr-only"> pagina’s</span></span>')
            ->toContain('Volgt de opbouw van je site.')
            ->and(blockOf($html, 'made-cms-blok-footer'))
            ->toContain('aria-labelledby="made-cms-blok-footer-naam" data-block="footer"')
            ->toContain('<details class="menublok-klap" open data-block-toggle>')
            ->toContain('<span class="menublok-naam" id="made-cms-blok-footer-naam">Footermenu</span>')
            ->toContain('<span class="menublok-aantal">2<span class="sr-only"> pagina’s</span></span>')
            ->toContain('Eigen volgorde, los van de opbouw van je site.')
            ->and(blockOf($html, 'made-cms-blok-top-bar'))->toContain('<p class="leeg">Er staat nog geen pagina in Topbalk.</p>')
            ->and(blockOf($html, 'made-cms-geen-menu'))
            ->toContain('<span class="menublok-naam" id="made-cms-geen-menu-naam">In geen menu</span>')
            ->toContain('Bereikbaar via een link of het adres.');
    });

    it('says by the address which menus hold a page', function (): void {
        $html = pagesScreen();
        $main = blockOf($html, 'made-cms-blok-main');
        $footer = blockOf($html, 'made-cms-blok-footer');
        $note = static fn (string $text): string => '<span class="boomrij-menus"><span aria-hidden="true">· </span>'.$text.'</span>';

        expect(rowOf($main, $this->contact))->toContain($note('ook in Footermenu'))
            ->and(rowOf($main, $this->join))->toContain($note('niet in het hoofdmenu, wel in Footermenu'))
            ->and(rowOf($main, $this->privacy))->toContain($note('niet in het hoofdmenu'))
            ->and(rowOf($main, $this->about))->not->toContain('boomrij-menus')
            ->and(rowOf($footer, $this->contact))->toContain($note('ook in het hoofdmenu'))
            ->and(rowOf($footer, $this->join))->not->toContain('boomrij-menus');
    });

    it('moves a page in another menu by its grip and the buttons up and down, with its whole address', function (): void {
        $footer = blockOf(pagesScreen(), 'made-cms-blok-footer');

        expect($footer)->toContain('<ul class="boom" data-list="footer" data-tree data-levels="1" data-moved=":title staat nu op plek :n van :m in Footermenu.">')
            ->toContain('<li class="boomrij concept" data-page="'.$this->contact->id.'" id="made-cms-rij-footer-'.$this->contact->id.'" data-parent="" data-depth="0" data-move="/made-cms/pages/'.$this->contact->id.'/menus/footer/position">')
            ->and(rowOf($footer, $this->contact))
            ->toContain('<span class="greep" aria-hidden="true">')
            ->toContain('role="group" aria-label="Contact verplaatsen in Footermenu"')
            ->toContain('data-move-to="up" aria-label="Contact een plek omhoog"')
            ->toContain('data-move-to="down" aria-label="Contact een plek omlaag"')
            ->not->toContain('data-move-to="indent"')
            ->not->toContain('data-tree-toggle')
            ->toContain('<span class="boomrij-pad">/contact</span>');
    });

    it('takes a page out of another menu with a form of its own', function (): void {
        expect(rowOf(blockOf(pagesScreen(), 'made-cms-blok-footer'), $this->join))
            ->toContain('<form class="boomrij-uit" method="post" action="/made-cms/pages/'.$this->join->id.'/menus/footer">')
            ->toContain('<input type="hidden" name="_method" value="DELETE">')
            ->toContain('<button type="submit" class="actie klein" aria-label="Lid worden uit Footermenu halen">Uit het menu</button>');
    });

    it('adds a page from the pages not in the menu yet, in the order of the tree', function (): void {
        $footer = blockOf(pagesScreen(), 'made-cms-blok-footer');

        expect($footer)->toContain('<summary class="tekstlink klein">Pagina toevoegen</summary>')
            ->toContain('<form class="menublok-formulier" method="post" action="/made-cms/pages/menus/footer">')
            ->toContain('<label for="made-cms-menu-pagina-footer">Pagina voor Footermenu</label>')
            ->and(str($footer)->after('name="page_id"')->before('</select>')->matchAll('~<option value="\d+">(.*?)</option>~')->all())
            ->toBe(['Home', 'Over ons', '– Team', 'Privacy'])
            ->and($footer)->toContain('<option value="'.$this->team->id.'">– Team</option>');
    });

    it('says so when every page is in the menu already', function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
        foreach ([$this->home, $this->about, $this->team, $this->privacy] as $position => $page) {
            Page::query()->whereKey($page->id)->first()?->menuItems()->create(['menu' => 'footer', 'position' => $position + 2]);
        }

        expect(blockOf(pagesScreen(), 'made-cms-blok-footer'))->toContain('<p class="veld-hint">Elke pagina staat al in Footermenu.</p>')
            ->not->toContain('name="page_id"');
    });

    it('shows a refusal in the block of its menu only, with the form open', function (): void {
        $editor = Editor::factory()->create();

        $this->actingAs($editor, 'made-cms')->from('/made-cms/pages')->post('made-cms/pages/menus/footer', ['page_id' => missingId()]);
        $html = (string) $this->get('made-cms/pages')->getContent();

        expect(blockOf($html, 'made-cms-blok-footer'))
            ->toContain('<details class="menublok-toevoegen" open >')
            ->toContain('<p class="veld-fout" id="made-cms-menu-pagina-footer-fout" role="alert">Die pagina is er niet meer. Kies een andere.</p>')
            ->and(blockOf($html, 'made-cms-blok-top-bar'))->not->toContain('veld-fout')->not->toContain('menublok-toevoegen" open');
    });

    it('leaves out the deleted pages and shows a draft in a menu as a draft', function (): void {
        DeletePage::run($this->join);

        $footer = blockOf(pagesScreen(), 'made-cms-blok-footer');

        expect(blockNames($footer))->toBe(['Contact'])
            ->and(rowOf($footer, $this->contact))->toContain('<span class="status">Concept</span>');
    });

    it('shows only the main menu, and the pages in no menu, on a site without other menus', function (): void {
        config(['made-cms-package.menus' => []]);

        $html = pagesScreen();

        expect(substr_count($html, '<section class="menublok"'))->toBe(2)
            ->and(blockNames(blockOf($html, 'made-cms-geen-menu')))->toBe(['Lid worden', 'Privacy'])
            ->and(rowOf(blockOf($html, 'made-cms-blok-main'), $this->join))->toContain('niet in het hoofdmenu</span>');
    });

    it('shows what a search finds in one flat list, without the blocks', function (): void {
        $html = (string) $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages?q=lid')->getContent();

        expect($html)->not->toContain('data-block=')
            ->toContain('<ul class="boom" data-list="found">')
            ->and(rowOf($html, $this->join))->toContain('in Footermenu</span>');
    });
});

describe('the tags of a page', function (): void {
    beforeEach(function (): void {
        $this->contact = Page::factory()->atPosition(0)->at('/contact')->withTags('Zomer', 'Actie', 'Nakijken', 'Archief')->create(['title' => 'Contact', 'slug' => 'contact']);
        $this->join = Page::factory()->atPosition(1)->at('/lid-worden')->withTags('Actie')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
        $this->privacy = Page::factory()->atPosition(2)->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);
    });

    /**
     * A tag of a row: a link that filters on it, or takes that filter away when it is on.
     */
    function rowTag(Page $page, Tag $tag, string $url, bool $on = false): string
    {
        return '<a class="boomrij-tag'.($on ? ' aan' : '').'" id="made-cms-rij-main-'.$page->id.'-tag-'.$tag->id.'" href="'.e($url).'" title="Filter op '.$tag->name.($on ? ' weghalen' : '').'" data-filter-link>'.$tag->name.'</a>';
    }

    it('shows the first two tags of a page in the order of their names, each filtering on itself, and how many more', function (): void {
        $actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();
        $archief = Tag::query()->named(TagName::fromString('Archief'))->firstOrFail();
        $row = rowOf(pagesScreen(), $this->contact);

        expect($row)->toContain(rowTag($this->contact, $actie, '/made-cms/pages?tags%5B%5D='.$actie->id).rowTag($this->contact, $archief, '/made-cms/pages?tags%5B%5D='.$archief->id))
            ->toContain('+2<span class="sr-only"> en nog 2 tags: Nakijken en Zomer</span>')
            ->and(rowOf(pagesScreen(), $this->join))->toContain(rowTag($this->join, $actie, '/made-cms/pages?tags%5B%5D='.$actie->id))
            ->not->toContain('boomrij-tagmeer');
    });

    it('adds a tag of a row to the search, or takes it away when it is on', function (): void {
        $actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();
        $archief = Tag::query()->named(TagName::fromString('Archief'))->firstOrFail();
        $html = (string) $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages?status[]=draft&tags[]='.$actie->id)->getContent();

        expect(rowOf($html, $this->contact))
            ->toContain(rowTag($this->contact, $actie, '/made-cms/pages?status%5B%5D=draft', on: true))
            ->toContain(rowTag($this->contact, $archief, '/made-cms/pages?status%5B%5D=draft&tags%5B%5D='.$actie->id.'&tags%5B%5D='.$archief->id))
            ->and(rowOf($html, $this->join))->toContain(rowTag($this->join, $actie, '/made-cms/pages?status%5B%5D=draft', on: true));
    });

    it('gives every row a window with its own tags ticked, which saves with a plain form', function (): void {
        $row = rowOf(pagesScreen(), $this->join);
        $actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();

        expect($row)->toContain('id="made-cms-rij-main-'.$this->join->id.'"')
            ->toContain('<summary class="tagplus" aria-label="Tags van Lid worden">+</summary>')
            ->toContain('action="/made-cms/pages/'.$this->join->id.'/tags"')
            ->toContain('name="_method" value="PUT"')
            ->toContain('<input type="hidden" name="block" value="main">')
            ->toContain('name="tags[]" value="'.$actie->id.'" checked')
            ->toContain('placeholder="Zoek of maak een tag"')
            ->toContain('name="make" value="1"')
            ->toContain('Tags zie je alleen hier, niet op de site.')
            ->and(rowOf(pagesScreen(), $this->privacy))->toContain('<summary class="tagplus" aria-label="Tags van Privacy">+ tag</summary>');
    });

    it('hands the script every tag once, with its count of pages', function (): void {
        $html = pagesScreen();
        $template = str($html)->after('<template data-tag-options>')->before('</template>')->value();
        $actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();

        expect(substr_count($html, '<template data-tag-options>'))->toBe(1)
            ->and($template)->toContain('data-tag-name="actie"')
            ->toContain('value="'.$actie->id.'"')
            ->toContain('2 pagina’s')
            ->toContain('1 pagina<')
            ->and(strpos($template, 'Actie'))->toBeLessThan(strpos($template, 'Archief'))
            ->and(strpos($template, 'Nakijken'))->toBeLessThan(strpos($template, 'Zomer'));
    });

    it('carries the search of the screen in the window of a row, apart from the tags of its page', function (): void {
        $actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();
        $html = (string) $this->actingAs(Editor::factory()->create(), 'made-cms')->get('made-cms/pages?q=lid&filter=draft&tags[]='.$actie->id)->getContent();

        expect(rowOf($html, $this->join))->toContain('<input type="hidden" name="screen[q]" value="lid">')
            ->toContain('<input type="hidden" name="screen[tags][]" value="'.$actie->id.'">')
            ->toContain('<input type="hidden" name="screen[changes]" value="1">')
            ->not->toContain('name="q"')
            ->not->toContain('name="filter"');
    });

    it('opens the window of the row with the refusal and the name as typed', function (): void {
        $this->actingAs(Editor::factory()->create(), 'made-cms')
            ->from('/made-cms/pages')
            ->put('made-cms/pages/'.$this->join->id.'/tags', ['new_tag' => str_repeat('a', 41), 'make' => '1', 'block' => 'main']);

        $html = (string) $this->get('made-cms/pages')->getContent();
        $row = rowOf($html, $this->join);

        expect($row)->toContain('<details class="tagkeuze" open')
            ->toContain('Houd de naam van een tag op hooguit 40 tekens.')
            ->toContain('value="'.str_repeat('a', 41).'"')
            ->and(rowOf($html, $this->contact))->not->toContain('Houd de naam van een tag');
    });
});

it('names the news after the label the site gives its collection, below the list', function (): void {
    useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));
    Page::factory()->at('/')->create(['title' => 'Home']);

    expect(pagesScreen(Role::ContentManager))
        ->toContain('<p class="paginanieuws">Blogberichten staan niet in deze lijst: die horen bij de verzameling Blog en krijgen vanzelf hun plek op de site. <a href="/made-cms/news">Naar Blog</a></p>');
});
