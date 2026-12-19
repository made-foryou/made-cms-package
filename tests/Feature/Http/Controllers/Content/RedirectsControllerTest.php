<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
});

function redirectsScreen(string $query = '', Role $role = Role::SeoSpecialist): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles($role)->create(['name' => 'Muriël']), 'made-cms')
        ->get('made-cms/redirects'.$query)
        ->assertOk()
        ->getContent();
}

/**
 * The site of the design (9.5, 17.7, 17.8, 17.15): pages, a dead door with a link on the site, one bots look for, an
 * ignored address, a moved redirect, an address of the former site, a chain and a temporary redirect past its last day.
 *
 * @return array<string, mixed>
 */
function redirectsScreenSite(): array
{
    $hit = static fn (string $path, HitOutcome $outcome, int $daysAgo, VisitSource $source, int $hits, string $referrer = '') => AddressHit::factory()->at($path)->outcome($outcome)->daysAgo($daysAgo)->from($source, $referrer)->hits($hits)->create();

    Page::factory()->published()->at('/')->create(['title' => 'Home', 'slug' => '']);
    $joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
    $times = Page::factory()->published()->at('/trainingstijden')->create(['title' => 'Trainingstijden', 'slug' => 'trainingstijden']);
    Page::factory()->published()->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);

    $creator = Editor::factory()->create(['name' => 'Sanne']);
    $moved = Redirect::factory()->at('/trainingen')->toPage($times)->origin(RedirectOrigin::Moved)->fromPage($times)->create(['created_at' => '2026-10-03 12:00:00', 'created_by' => $creator->id, 'last_used_at' => '2026-11-27 18:00:00']);
    Redirect::factory()->at('/over')->toUrl('https://www.nttb.nl')->origin(RedirectOrigin::Imported)->create();
    $old = Page::factory()->published()->at('/lid-worden-oud')->create(['title' => 'Lid worden (oud)', 'slug' => 'lid-worden-oud']);
    DeletePage::run($old, $joining->id);
    $chain = Redirect::factory()->at('/inschrijven')->toUrl('/lid-worden-oud')->create();
    $expired = Redirect::factory()->at('/zomeractie')->toPage($joining)->temporary('2026-08-31')->create();
    $hit('/trainingen', HitOutcome::Redirected, 3, VisitSource::Google, 58);
    $hit('/zomeractie', HitOutcome::NotFound, 1, VisitSource::Direct, 41);

    $door = NotFoundPath::factory()->at('/contact.html')->seen(CarbonImmutable::parse('2026-11-01 10:00:00'), CarbonImmutable::parse('2026-11-27 10:00:00'))->create();
    $hit('/contact.html', HitOutcome::NotFound, 1, VisitSource::Google, 9);
    $hit('/contact.html', HitOutcome::NotFound, 2, VisitSource::Internal, 3, '/trainingstijden');
    $hit('/contact.html', HitOutcome::NotFound, 2, VisitSource::Direct, 2);
    $bots = NotFoundPath::factory()->at('/wp-admin')->create();
    $hit('/wp-admin', HitOutcome::NotFound, 4, VisitSource::Bot, 31);
    $ignored = NotFoundPath::factory()->at('/xmlrpc.php')->ignoredAt(CarbonImmutable::parse('2026-11-02 10:00:00'))->create();
    $hit('/xmlrpc.php', HitOutcome::NotFound, 8, VisitSource::Bot, 7);

    $link = Link::factory()->create(['target_key' => LinkTarget::from(['url' => '/contact.html'])?->key(), 'url' => '/contact.html']);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $times->id]);

    return ['door' => $door, 'bots' => $bots, 'ignored' => $ignored, 'moved' => $moved, 'chain' => $chain, 'expired' => $expired, 'joining' => $joining];
}

it('is the screen Redirects at its own address', function (): void {
    expect(route('made-cms-package.screens.redirects', [], false))->toBe('/made-cms/redirects');
});

it('opens for the admin, the SEO specialist and the webmaster', function (Role $role, int $status): void {
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/redirects')
        ->assertStatus($status);
})->with([
    [Role::Admin, 200],
    [Role::SeoSpecialist, 200],
    [Role::Webmaster, 200],
    [Role::ContentManager, 403],
    [Role::Owner, 403],
]);

it('sends a guest to the login', function (): void {
    $this->get('made-cms/redirects')->assertRedirect(route('made-cms-package.login'));
});

it('is a screen of the shell that nobody caches or frames, under Vindbaarheid', function (): void {
    $response = $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')->get('made-cms/redirects');

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<span class="eyebrow">Vindbaarheid</span>', false)
        ->assertSee('<h1 id="made-cms-titel">Redirects</h1>', false)
        ->assertSee('<a class="navitem actief" href="/made-cms/redirects" aria-current="page">', false);

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('lists the dead doors, the urgent first, each with its proposal, and folds away those only bots tried', function (): void {
    redirectsScreenSite();
    $screen = redirectsScreen();

    expect($screen)
        ->toContain('Bezoekers die een dichte deur vonden')
        ->toContain('1 adres zonder redirect')
        ->toContain('<span class="sr-only">Dringend: </span>/contact.html')
        ->toContain('14 keer in 30 dagen · 9 via Google')
        ->toContain('<span class="deurrij-doel">/contact</span>')
        ->toContain('<details class="deurenbots">')
        ->toContain('<summary class="tekstlink klein">1 adres waar alleen bots kwamen</summary>')
        ->toContain('Geen mens en geen Google kwam hier. Ze tellen niet mee; doorsturen of negeren kan wel.')
        ->toContain('<span class="sr-only">Alleen bots: </span>/wp-admin')
        ->toContain('31 keer in 30 dagen · alleen bots')
        ->toContain('<span class="deurrij-doel">negeren</span>')
        ->and(strpos($screen, '/contact.html'))->toBeLessThan(strpos($screen, '<details class="deurenbots">'))
        ->and(strpos($screen, '<details class="deurenbots">'))->toBeLessThan(strpos($screen, '/wp-admin'));
});

it('opens the first dead door with where its visitors came from, the proposal and the pages whose links follow', function (): void {
    $site = redirectsScreenSite();
    $screen = redirectsScreen();

    expect($screen)
        ->toContain('id="made-cms-redirect-kop" class="redirectpaneel-pad">/contact.html</h2>')
        ->toContain('14 keer bezocht in 30 dagen: 9 via Google, 3 via een link op Trainingstijden en 2 direct.')
        ->toContain('name="to" value="/contact"')
        ->toContain('Het CMS stelt dit voor omdat deze pagina dezelfde naam heeft.')
        ->toContain('data-fill="made-cms-redirect-naar" data-value="/contact" aria-pressed="true">/contact</button>')
        ->toContain('data-value="/" aria-pressed="false">/ (home)</button>')
        ->toContain('Werkt direct. Stuur je door naar een pagina, dan gaan de links op Trainingstijden mee.')
        ->toContain('action="/made-cms/redirects/doors/'.$site['door']->id.'/forward"')
        ->toContain('action="/made-cms/redirects/doors/'.$site['door']->id.'/ignore"');
});

it('opens the dead door asked for, and says why a bot address has no destination', function (): void {
    $site = redirectsScreenSite();

    expect(redirectsScreen('?door='.$site['bots']->id))
        ->toContain('<details class="deurenbots" open>')
        ->toContain('class="redirectpaneel-pad">/wp-admin</h2>')
        ->toContain('name="to" value=""')
        ->toContain('Bots zoeken dit adres, bijvoorbeeld om WordPress te vinden. Negeren ligt voor de hand.');
});

it('lists the ignored addresses with how often they were asked for since, to bring back', function (): void {
    $site = redirectsScreenSite();

    expect(redirectsScreen())
        ->toContain('Genegeerde adressen')
        ->toContain('Genegeerd op 2 november · sindsdien 7 keer')
        ->toContain('action="/made-cms/redirects/doors/'.$site['ignored']->id.'/restore"')
        ->toContain('aria-label="/xmlrpc.php terughalen">Terughalen</button>');
});

it('lists every redirect with its use, how it came about and how it stands', function (): void {
    redirectsScreenSite();

    expect(redirectsScreen())
        ->toContain('/trainingen <span aria-hidden="true">→</span><span class="sr-only">naar</span> /trainingstijden')
        ->toContain('58 keer gebruikt in 30 dagen')
        ->toContain('Automatisch, na verhuizen op 3 oktober')
        ->toContain('Adres van de vorige site')
        ->toContain('Na verwijderen van Lid worden (oud) op vandaag')
        ->toContain('Ketting: /inschrijven → /lid-worden-oud → /lid-worden. Herstellen laat hem direct naar /lid-worden wijzen.')
        ->toContain('Tijdelijk, verlopen op 31 augustus · 41 keer een dichte deur in 30 dagen')
        ->toContain('<span class="pil let-op">Verlopen</span>')
        ->toContain('>Herstellen</a>')
        ->toContain('Redirects die een jaar niet gebruikt zijn worden hier gemeld; weggooien doe je zelf.');
});

it('offers the filters with their counts and shows only the chains or the redirects that do not work', function (): void {
    redirectsScreenSite();

    expect(redirectsScreen())
        ->toContain('name="filter" value="doors" aria-pressed="true"><span class="filter-bol alarm" aria-hidden="true"></span>1 adres zonder redirect</button>')
        ->toContain('>1 ketting</button>')
        ->toContain('>1 werkt niet</button>')
        ->toContain('>5 redirects</button>');

    $chains = redirectsScreen('?filter=chains');

    expect($chains)
        ->not->toContain('Bezoekers die een dichte deur vonden')
        ->toContain('Twee sprongen waar één genoeg is')
        ->not->toContain('/zomeractie <span');

    expect(redirectsScreen('?filter=broken'))->toContain('/zomeractie <span')->not->toContain('/trainingen <span');
});

it('opens the first redirect when only the redirects show, and never says there are no dead doors', function (): void {
    redirectsScreenSite();

    expect(redirectsScreen('?filter=redirects'))
        ->not->toContain('Bezoekers die een dichte deur vonden')
        ->not->toContain('Geen dichte deuren in de afgelopen 30 dagen')
        ->not->toContain('deurenbots')
        ->toContain('Twee sprongen waar één genoeg is');
});

it('opens a chain with its hops now and after fixing it, and its form when asked', function (): void {
    $site = redirectsScreenSite();

    expect(redirectsScreen('?redirect='.$site['chain']->id))
        ->toContain('Twee sprongen waar één genoeg is')
        ->toContain('/inschrijven stuurt door naar /lid-worden-oud, en dat adres stuurt zelf weer door.')
        ->toContain('<span class="klein">Sprong 1 · 301</span>')
        ->toContain('<span class="klein">direct · 301</span>')
        ->toContain('action="/made-cms/redirects/'.$site['chain']->id.'/flatten"');

    expect(redirectsScreen('?redirect='.$site['chain']->id.'&edit=1'))
        ->toContain('Deze redirect gaat via /lid-worden-oud. Herstellen laat hem direct naar /lid-worden wijzen.')
        ->toContain('name="from" value="/inschrijven"');
});

it('says of a redirect to an address the check found broken why visitors do not get there', function (): void {
    redirectsScreenSite();
    $forum = Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::Dns, failures: 2)
        ->create(['url' => 'https://oud-forum.example', 'target_key' => LinkTarget::from(['url' => 'https://oud-forum.example'])?->key()]);
    $redirect = Redirect::factory()->at('/forum')->create(['link_id' => $forum->id]);

    expect(redirectsScreen('?filter=broken'))
        ->toContain('Het domein van https://oud-forum.example bestaat niet meer: bezoekers komen er niet terecht.');

    expect(redirectsScreen('?redirect='.$redirect->id.'&edit=1'))
        ->toContain('<span class="pil let-op">Werkt niet</span>');
});

it('says of a redirect to a page that is not on the site that visitors find a dead door, also for an article taken off it', function (): void {
    redirectsScreenSite();
    $article = Page::factory()->article(Page::factory()->published()->at('/nieuws')->create())->datedAt(now()->subWeek())
        ->at('/nieuws/open-dag')->create(['title' => 'Open dag']);
    Redirect::factory()->at('/open-dag')->toPage($article)->create();

    expect(redirectsScreen('?filter=broken'))
        ->toContain('Open dag staat niet op de site: bezoekers vinden een dichte deur tot je hem publiceert.')
        ->not->toContain('is nog een concept');
});

it('names an article in the list of redirects without the asterisks of the emphasis in its title', function (): void {
    redirectsScreenSite();
    $overview = Page::factory()->published()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws']);
    $offline = Page::factory()->article($overview)->datedAt(now()->subWeek())->at('/nieuws/open-dag')->create(['title' => 'De *open* dag', 'slug' => 'open-dag']);
    $binned = Page::factory()->article($overview)->published()->datedAt(now()->subWeek())->at('/nieuws/kerstmarkt')->create(['title' => 'De *kerst*markt', 'slug' => 'kerstmarkt']);
    $removed = Page::factory()->article($overview)->published()->datedAt(now()->subWeek())->at('/nieuws/clubdag')->create(['title' => 'De *club*dag', 'slug' => 'clubdag']);
    Redirect::factory()->at('/open-dag')->toPage($offline)->create();
    Redirect::factory()->at('/kerstmarkt')->toPage($binned)->create();
    DeletePage::run($binned, null);
    DeletePage::run($removed, $overview->id);

    $broken = redirectsScreen('?filter=broken');
    $all = redirectsScreen('?filter=redirects');

    expect($broken)
        ->toContain('De open dag staat niet op de site')
        ->toContain('De kerstmarkt ligt in de prullenbak')
        ->toContain('De kerstmarkt (prullenbak)')
        ->not->toContain('*open*')
        ->not->toContain('*kerst*')
        ->and($all)
        ->toContain('Na verwijderen van De clubdag op vandaag')
        ->not->toContain('*club*');
});

it('offers the article a redirect leads to without the asterisks of the emphasis in its title', function (): void {
    redirectsScreenSite();
    $overview = Page::factory()->published()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws']);
    $article = Page::factory()->article($overview)->published()->datedAt(now()->subWeek())->at('/nieuws/open-dag')->create(['title' => 'De *open* dag', 'slug' => 'open-dag']);
    $redirect = Redirect::factory()->at('/open-dag')->toPage($article)->create();

    expect(redirectsScreen('?redirect='.$redirect->id))
        ->toContain('<option value="'.$article->id.'" selected>De open dag · /nieuws/open-dag</option>')
        ->not->toContain('*open*');
});

it('names an article whose links follow a dead door without the asterisks of the emphasis in its title', function (): void {
    redirectsScreenSite();
    $overview = Page::factory()->published()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws']);
    $link = Link::factory()->create(['target_key' => LinkTarget::from(['url' => '/aanmelden.html'])?->key(), 'url' => '/aanmelden.html']);
    $article = Page::factory()->article($overview)->published()->datedAt(now()->subWeek())->at('/nieuws/open-dag')->create(['title' => 'De *open* dag', 'slug' => 'open-dag']);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $article->id]);
    $door = NotFoundPath::factory()->at('/aanmelden.html')->create();

    expect(redirectsScreen('?door='.$door->id))
        ->toContain('dan gaan de links op De open dag mee.')
        ->not->toContain('*open*');
});

it('opens a redirect to change with its use, who made it, and the choices of one past its last day', function (): void {
    $site = redirectsScreenSite();

    expect(redirectsScreen('?redirect='.$site['moved']->id))
        ->toContain('Redirect bewerken')
        ->toContain('58 keer gebruikt in 30 dagen, laatst gisteren')
        ->toContain('Aangemaakt op 3 oktober door Sanne')
        ->toContain('<option value="'.$site['moved']->link?->page_id.'" selected>Trainingstijden · /trainingstijden</option>')
        ->toContain('name="to_kind" value="page" checked')
        ->toContain('<span class="pil">Actief</span>');

    expect(redirectsScreen('?redirect='.$site['expired']->id))
        ->toContain('<strong>Verlopen op 31 augustus.</strong> Sinds die dag doet deze redirect niets meer: wie /zomeractie opvraagt, krijgt een dichte deur.')
        ->toContain('action="/made-cms/redirects/'.$site['expired']->id.'/extend"')
        ->toContain('action="/made-cms/redirects/'.$site['expired']->id.'/permanent"')
        ->toContain('name="ends_on" value="2026-08-31"')
        ->toContain('<strong>/zomeractie weghalen?</strong>');
});

it('opens the form of a new redirect with the published pages to choose', function (): void {
    redirectsScreenSite();

    expect(redirectsScreen('?new=1'))
        ->toContain('Nieuwe redirect · met de hand')
        ->toContain('Waar vandaan, waarheen?')
        ->toContain('action="/made-cms/redirects"')
        ->toContain('Een pad op je site, zonder ttvmerwestad.nl ervoor.')
        ->toContain('<option value="')
        ->toContain('Lid worden · /lid-worden</option>')
        ->not->toContain('Lid worden (oud) ·');
});

it('says all is well without dead doors, and explains the screen without redirects', function (): void {
    expect(redirectsScreen())
        ->toContain('Geen dichte deuren')
        ->toContain('Nog geen redirects')
        ->toContain('Alles loopt door.')
        ->toContain('Geen dichte deuren in de afgelopen 30 dagen, en nog geen redirects nodig geweest.');

    Redirect::factory()->at('/oud')->toUrl('https://www.nttb.nl')->create();

    expect(redirectsScreen())->toContain('Geen dichte deuren in de afgelopen 30 dagen. Je redirect doet zijn werk.');
});

it('never refuses its address', function (string $query): void {
    redirectsScreenSite();

    expect(redirectsScreen($query))->toContain('<h1 id="made-cms-titel">Redirects</h1>');
})->with(['?filter=onbekend', '?filter[]=chains', '?door=999999', '?door=abc', '?redirect=-1', '?redirect[]=1', '?new=ja']);

it('reads the screen in the same number of queries, however many dead doors and redirects there are', function (): void {
    noteRunningVersion();

    redirectsScreenSite();
    $editor = Editor::factory()->withRoles(Role::SeoSpecialist)->create();
    $count = 0;
    DB::listen(static function (QueryExecuted $query) use (&$count): void {
        $count++;
    });

    $this->actingAs($editor, 'made-cms')->get('made-cms/redirects')->assertOk();
    $few = $count;

    foreach (range(1, 12) as $number) {
        NotFoundPath::factory()->at("/oud-{$number}")->create();
        Redirect::factory()->at("/kort-{$number}")->toUrl('https://www.nttb.nl/'.$number)->create();
    }

    $count = 0;
    $this->actingAs($editor, 'made-cms')->get('made-cms/redirects')->assertOk();

    expect($count)->toBe($few);
});

it('says there are no dead doors when only bots tried an address, and opens none of theirs by itself', function (): void {
    NotFoundPath::factory()->at('/oude-feed')->create();
    AddressHit::factory()->at('/oude-feed')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Bot)->hits(31)->create();
    NotFoundPath::factory()->at('/random-xyz.php')->create();
    AddressHit::factory()->at('/random-xyz.php')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Bot)->hits(2)->create();
    $screen = redirectsScreen();

    expect($screen)
        ->toContain('name="filter" value="doors" aria-pressed="true"><span class="filter-bol goed" aria-hidden="true"></span>Geen dichte deuren</button>')
        ->toContain('Geen dichte deuren in de afgelopen 30 dagen')
        ->toContain('<summary class="tekstlink klein">2 adressen waar alleen bots kwamen</summary>')
        ->not->toContain('class="redirectpaneel-pad">/oude-feed</h2>')
        ->and(strpos($screen, 'Geen dichte deuren in de afgelopen 30 dagen'))->toBeLessThan(strpos($screen, '<details class="deurenbots">'));

    config(['made-cms-package.launcher.locale' => 'en']);

    expect(redirectsScreen())
        ->toContain('<summary class="tekstlink klein">2 addresses only bots tried</summary>')
        ->toContain('No person and no Google came here. They do not count; you can still forward or ignore them.')
        ->toContain('<span class="sr-only">Bots only: </span>/oude-feed');
});
