<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://site.example', 'app.name' => 'Voorbeeldclub']);
    $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00'));
});

function linksScreen(string $query = '', Role ...$roles): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles(...($roles ?: [Role::Admin]))->create(), 'made-cms')
        ->get('made-cms/links'.$query)
        ->assertOk()
        ->getContent();
}

/**
 * The words of a piece of the screen, as an editor reads them.
 */
function wordsOf(string $html, string $from = '<h1 id="made-cms-titel"', string $to = '</main>'): string
{
    $start = strpos($html, $from);
    $piece = $start === false ? '' : substr($html, $start, (int) (strpos($html, $to, $start) ?: strlen($html)) - $start);

    return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($piece))));
}

it('opens for the admin, the SEO specialist and the webmaster', function (Role $role, int $status): void {
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/links')
        ->assertStatus($status);
})->with([
    [Role::Admin, 200],
    [Role::SeoSpecialist, 200],
    [Role::Webmaster, 200],
    [Role::ContentManager, 403],
    [Role::Owner, 403],
]);

it('lists the destinations with how they stand and how they open, and opens the first', function (): void {
    $club = address('https://example.org/uitslagen');
    $shop = address('https://example.org/winkel');
    $shop->update(['new_tab' => true, 'sponsored' => true]);
    pageLinking('Teams', [heroTo($club, 'a', 'de uitslagen'), heroTo($shop, 'b')]);
    pageLinking('Agenda', [heroTo($club, 'a', 'stand en uitslagen')]);

    $html = linksScreen();
    $words = wordsOf($html);

    expect($words)
        ->toContain('2 externe bestemmingen')
        ->toContain('Alle 2')
        ->toContain('Extern, gesorteerd op aantal pagina’s waar de link staat')
        ->toContain('example.org/uitslagen Op 2 pagina’s · werkt')
        ->toContain('example.org/winkel Op 1 pagina · werkt')
        ->toContain('sponsored nieuw tabblad')
        ->toContain('Externe bestemming example.org/uitslagen')
        ->toContain('Staat op 2 pagina’s')
        ->toContain('als “de uitslagen”')
        ->toContain('als “stand en uitslagen”')
        ->toContain('Hoe zoekmachines deze link zien')
        ->toContain('Opslaan voor alle 2 pagina’s')
        ->and($html)
        ->toContain('href="/made-cms/links?filter=external&amp;link='.$club->id.'#made-cms-afwerken" aria-current="true"')
        ->toContain('id="made-cms-afwerken" tabindex="-1"')
        ->not->toContain(' style="');
});

it('opens with what is broken and says why', function (): void {
    $gone = address('https://example.org/weg', LinkCheckStatus::Broken, LinkProblem::Dns);
    $club = address('https://example.org/club');
    pageLinking('Teams', [heroTo($gone, 'a'), heroTo($club, 'b')]);

    $html = linksScreen();

    expect(wordsOf($html))
        ->toContain('1 gebroken')
        ->toContain('Gebroken, gesorteerd op aantal')
        ->toContain('Op 1 pagina · gebroken: domein bestaat niet meer')
        ->toContain('Gebroken: domein bestaat niet meer · gecontroleerd')
        ->not->toContain('example.org/club')
        ->and($html)->toContain('name="filter" value="broken" aria-pressed="true"');
});

it('names a check that failed once or that a site does not allow, without calling the link broken', function (): void {
    $slow = address('https://example.org/traag');
    $slow->forceFill(['check_failures' => 1, 'check_reason' => LinkProblem::Timeout])->save();
    $closed = address('https://example.net/dicht', LinkCheckStatus::CannotCheck, LinkProblem::Refused);
    $new = Link::factory()->create(['url' => 'https://example.com/nieuw', 'target_key' => hash('sha256', 'nieuw')]);
    pageLinking('Teams', [heroTo($slow, 'a'), heroTo($closed, 'b'), heroTo($new, 'c')]);

    expect(wordsOf(linksScreen()))
        ->toContain('laatste controle mislukt: antwoordt niet')
        ->toContain('niet te controleren: laat de controle niet toe')
        ->toContain('nog niet gecontroleerd')
        ->not->toContain('gebroken');
});

it('says what a place chose itself, which version it is in and that its text says nothing', function (): void {
    $joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid *worden*']);
    $link = Link::factory()->toPage($joining)->create(['new_tab' => false]);
    pageLinking('Teams', [heroTo($link, 'a', 'Klik hier', ['new_tab' => true])]);
    pageLinking('Agenda', [], [heroTo($link, 'b', 'Word lid')]);

    expect(wordsOf(linksScreen('?link='.$link->id)))
        ->toContain('Pagina op je site Lid worden')
        ->toContain('Linktekst zegt niets. Overweeg “Lid worden”.')
        ->toContain('Kiest zelf: nieuw tabblad')
        ->toContain('1 plek kiest zelf en houdt die keuze.')
        ->toContain(__('made-cms-package::media.library.draft_only', [], 'nl'))
        ->not->toContain('nofollow Vraag Google')
        ->not->toContain('*');
});

it('offers for an email address neither options nor a check', function (): void {
    $mail = Link::factory()->create(['kind' => 'email', 'url' => null, 'email' => 'info@site.example', 'target_key' => hash('sha256', 'mail')]);
    pageLinking('Contact', [heroTo($mail, 'a', 'Mail ons')]);

    $html = linksScreen();

    expect(wordsOf($html))->toContain('E-mailadres info@site.example')
        ->and($html)->not->toContain('action="/made-cms/links/'.$mail->id.'"')
        ->not->toContain('links/'.$mail->id.'/check');
});

it('gives the way to the strip only to an editor who opens the screen of its page', function (): void {
    $link = address('https://example.org/club');
    $page = pageLinking('Teams', [heroTo($link, 'a')]);
    $edit = 'href="/made-cms/pages/'.$page->id.'/edit?strip=a"';

    expect(linksScreen())->toContain($edit)
        ->and(linksScreen('?view=pages&page='.$page->id))->toContain($edit)
        ->and(wordsOf(linksScreen('', Role::SeoSpecialist)))->toContain('Teams als “Lid worden”');
});

it('opens an address in a new tab without telling it where the editor came from', function (): void {
    pageLinking('Teams', [heroTo(address('https://example.org/club?a=1&b=2'), 'a')]);

    expect(linksScreen())->toContain('href="https://example.org/club?a=1&amp;b=2" target="_blank" rel="noopener noreferrer"');
});

it('names the redirects that lead to the destination, with the way to them', function (): void {
    $joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']);
    $link = Link::factory()->toPage($joining)->create();
    pageLinking('Teams', [heroTo($link, 'a')]);
    Redirect::factory()->at('/inschrijven')->toPage($joining)->create();

    expect(wordsOf(linksScreen('?link='.$link->id)))->toContain('Redirects hierheen: /inschrijven. Naar Redirects');
});

it('shows the links to the site itself in one line below those to other sites', function (): void {
    $joining = Link::factory()->toPage(Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']))->create();
    pageLinking('Teams', [heroTo(address('https://example.org/club'), 'a'), heroTo($joining, 'b')]);

    $html = linksScreen('?filter=external');

    expect(wordsOf($html))->toContain('1 interne bestemming Toon interne')
        ->and($html)->toContain('href="/made-cms/links?filter=internal"')
        ->and(wordsOf(linksScreen('?filter=internal')))->not->toContain('Toon interne');
});

it('shows the pages in the order of the menu with their links, one page open at a time', function (): void {
    $club = address('https://example.org/club');
    $gone = address('https://example.org/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $teams = pageLinking('Teams', [heroTo($club, 'a', 'de club'), heroTo($gone, 'b', 'lees meer')]);
    $agenda = pageLinking('Agenda', [heroTo($club, 'a')]);

    $closed = linksScreen('?view=pages');
    $open = linksScreen('?view=pages&page='.$teams->id);

    expect(wordsOf($closed))
        ->toContain('Alle pagina’s, in de volgorde van het menu.')
        ->toContain('0 intern 1 extern 1 gebroken')
        ->not->toContain('“de club”')
        ->and($closed)->toContain('href="/made-cms/links?view=pages&amp;filter=all&amp;page='.$agenda->id.'#made-cms-pagina-'.$agenda->id.'" aria-expanded="false"')
        ->and(wordsOf($open))
        ->toContain('“de club” example.org/club extern')
        ->toContain('“lees meer” example.org/weg Gebroken: bestaat niet meer (404) Linktekst zegt niets over waar hij heen gaat.')
        ->and($open)->toContain('id="made-cms-pagina-'.$teams->id.'"')
        ->toContain('aria-expanded="true"')
        ->toContain('href="/made-cms/links?link='.$gone->id.'#made-cms-afwerken"');
});

it('offers to replace a destination on a page, open while it is broken, with the published pages to choose from', function (): void {
    Page::factory()->published()->at('/contact')->create(['title' => 'Contact']);
    $gone = address('https://example.org/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $club = address('https://example.org/club');
    pageLinking('Teams', [heroTo($gone, 'a'), heroTo($club, 'b')]);
    pageLinking('Agenda', [heroTo($gone, 'a')]);

    $broken = linksScreen('?link='.$gone->id);
    $working = linksScreen('?link='.$club->id);

    expect($broken)
        ->toMatch('~<details class="bevestig linkvervang" id="made-cms-vervang"\s+open\s*>~')
        ->toContain('action="/made-cms/links/'.$gone->id.'/replace"')
        ->toContain('name="address" value="https://example.org/weg"')
        ->and(wordsOf($broken))
        ->toContain('Vervang door')
        ->toContain('Contact (/contact)')
        ->toContain('Vervang op 2 pagina’s')
        ->toContain('Dit werkt meteen, op de site en in concepten, zonder publiceren.')
        ->and($working)->toContain('<details class="bevestig linkvervang" id="made-cms-vervang">');
});

it('leads from a broken link on a page to replacing it', function (): void {
    $gone = address('https://example.org/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $club = address('https://example.org/club');
    $teams = pageLinking('Teams', [heroTo($gone, 'a', 'lees meer'), heroTo($club, 'b', 'de club')]);

    $open = linksScreen('?view=pages&page='.$teams->id);

    expect($open)
        ->toContain('href="/made-cms/links?filter=broken&amp;link='.$gone->id.'#made-cms-vervang" aria-label="Vervang: lees meer">Vervang</a>')
        ->toContain('aria-label="Bewerken: de club">Bewerken</a>');
});

it('keeps the view when the filter changes', function (): void {
    pageLinking('Teams', [heroTo(address('https://example.org/club'), 'a')]);

    expect(linksScreen('?view=pages'))->toContain('<input type="hidden" name="view" value="pages">')
        ->and(linksScreen())->not->toContain('name="view"');
});

it('shows fifty at a time, and as many more as it takes to reach the one that is open', function (): void {
    $links = collect(range(1, 55))->map(static fn (int $number): Link => address(sprintf('https://example.org/%02d', $number)));
    pageLinking('Teams', $links->map(static fn (Link $link, int $at): array => heroTo($link, 's'.$at))->all());

    $first = linksScreen();
    $last = linksScreen('?link='.$links->last()?->id);

    expect(substr_count($first, 'class="metarij bestemmingrij'))->toBe(50)
        ->and(wordsOf($first))->toContain('Meer tonen 50 van 55')
        ->and($first)->toContain('shown=100')
        ->and(substr_count($last, 'class="metarij bestemmingrij'))->toBe(55)
        ->and(wordsOf($last))->not->toContain('Meer tonen');
});

it('folds the places past the first eight', function (): void {
    $club = address('https://example.org/club');
    pageLinking('Teams', array_map(static fn (int $number): array => heroTo($club, 's'.$number, 'link '.$number), range(1, 10)));

    expect(wordsOf(linksScreen()))->toContain('Toon nog 2 plekken');
});

it('says when the addresses were checked, or that a round runs', function (): void {
    pageLinking('Teams', [heroTo(address('https://example.org/club'), 'a')]);

    expect(wordsOf(linksScreen()))->toContain('Gecontroleerd')->toContain('opnieuw controleren');

    StartLinkCheck::claim();

    expect(wordsOf(linksScreen()))->toContain('De controle loopt, gestart')->toContain('vernieuwen')
        ->not->toContain('opnieuw controleren');

    Cache::flush();
});

it('says on a site without links how one comes here', function (): void {
    expect(wordsOf(linksScreen()))->toContain('Nog geen links')->not->toContain('opnieuw controleren');
});

it('opens for every address, also one it does not know', function (string $query): void {
    pageLinking('Teams', [heroTo(address('https://example.org/club'), 'a')]);

    expect(wordsOf(linksScreen($query)))->toContain('example.org/club');
})->with([
    '?filter=onzin', '?filter[]=broken', '?link=999999', '?link=-1', '?link[]=1', '?shown=1e9', '?view=onzin', '?filter=broken', '?page=1&link=abc',
]);

it('shows no address of a page the editor wrote as markup', function (): void {
    pageLinking('<b>Teams</b>', [heroTo(address('https://example.org/"><script>alert(1)</script>'), 'a', '<img src=x>')]);

    expect(linksScreen())->not->toContain('<script>alert(1)')->not->toContain('<img src=x>')->not->toContain('<b>Teams');
});
