<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\OpenLinksOverview;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Content\Data\LinkOnPage;
use Made\CmsPackage\Content\Data\LinkPage;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Data\LinksOverview;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\ListedLink;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\LinkView;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://site.example']);
    $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00'));
});

function openLinks(?LinkFilter $filter = null, ?int $link = null, LinkView $view = LinkView::Destinations, ?int $page = null): LinksOverview
{
    return OpenLinksOverview::run(new LinkSearch($view, $filter, $link, $page));
}

/**
 * @return list<int>
 */
function linkIds(LinksOverview $overview): array
{
    return array_map(static fn (ListedLink $link): int => $link->id, $overview->links);
}

/**
 * @return array<string, array{int, int, int}> the site, elsewhere and broken of every page by its title
 */
function linkPages(LinksOverview $overview): array
{
    return array_combine(
        array_map(static fn (LinkPage $page): string => $page->title, $overview->pages),
        array_map(static fn (LinkPage $page): array => [$page->site, $page->elsewhere, $page->broken], $overview->pages),
    );
}

it('counts a destination once per filter and lists those on the most pages first', function (): void {
    $club = address('https://example.org/club');
    $shop = address('https://example.org/winkel');
    $gone = address('https://example.org/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $joining = Link::factory()->toPage(Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']))->create();
    $mail = Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'info@site.example', 'target_key' => LinkTarget::from(['email' => 'info@site.example'])?->key()]);
    $rules = Link::factory()->toFile(Media::factory()->document()->create())->create();
    address('https://example.org/nergens');

    pageLinking('Teams', [heroTo($shop, 'a'), heroTo($club, 'b'), heroTo($club, 'c'), heroTo($joining, 'd')]);
    pageLinking('Agenda', [heroTo($shop, 'a'), heroTo($gone, 'b')]);
    pageLinking('Contact', [heroTo($shop, 'a'), heroTo($mail, 'b'), heroTo($rules, 'c')]);

    $all = openLinks(LinkFilter::All);

    expect($all->counts)->toBe(['broken' => 1, 'external' => 3, 'internal' => 1, 'all' => 6])
        ->and($all->internalBroken)->toBe(0)
        ->and($all->links[0]->id)->toBe($shop->id)
        ->and($all->links[0]->pages)->toBe(3)
        ->and($all->links[0]->places)->toBe(3)
        ->and($all->links)->toHaveCount(6)
        ->and(linkIds(openLinks(LinkFilter::External)))->toBe([$shop->id, $club->id, $gone->id])
        ->and(openLinks(LinkFilter::External)->links[1]->places)->toBe(2)
        ->and(openLinks(LinkFilter::External)->links[1]->pages)->toBe(1)
        ->and(linkIds(openLinks(LinkFilter::Internal)))->toBe([$joining->id])
        ->and(linkIds(openLinks(LinkFilter::Broken)))->toBe([$gone->id]);
});

it('counts a place in both versions once, one in a single version too, and nothing on a page in the bin', function (): void {
    [$kept, $left, $coming, $binned] = [address('https://example.org/1'), address('https://example.org/2'), address('https://example.org/3'), address('https://example.org/4')];

    pageLinking('Teams', [heroTo($kept, 'a'), heroTo($left, 'b')], [heroTo($kept, 'a'), heroTo($coming, 'b')]);
    pageLinking('Weg', [heroTo($binned, 'a'), heroTo($kept, 'b')])->delete();

    $overview = openLinks();

    expect(linkIds($overview))->toBe([$kept->id, $left->id, $coming->id])
        ->and(array_map(static fn (ListedLink $link): array => [$link->pages, $link->places], $overview->links))->toBe([[1, 1], [1, 1], [1, 1]]);
});

it('opens on what is broken, then on the links to other sites, then on all of them', function (): void {
    $mail = Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'info@site.example', 'target_key' => 'mail']);
    pageLinking('Contact', [heroTo($mail, 'a')]);
    expect(openLinks()->filter)->toBe(LinkFilter::All);

    pageLinking('Teams', [heroTo(address('https://example.org/club'), 'a')]);
    expect(openLinks()->filter)->toBe(LinkFilter::External);

    pageLinking('Agenda', [heroTo(address('/weg', LinkCheckStatus::Broken, LinkProblem::NotFound), 'a')]);
    expect(openLinks()->filter)->toBe(LinkFilter::Broken)
        ->and(openLinks()->internalBroken)->toBe(1);
});

it('lets a filter that holds nothing give way, so the last link that is mended leaves no empty screen', function (): void {
    pageLinking('Teams', [heroTo(address('https://example.org/club'), 'a')]);

    expect(openLinks(LinkFilter::Broken)->filter)->toBe(LinkFilter::External)
        ->and(openLinks(LinkFilter::Internal)->filter)->toBe(LinkFilter::External);

    expect(openLinks(LinkFilter::Broken, view: LinkView::Pages)->filter)->toBe(LinkFilter::All);
});

it('has nothing to open on a site without links', function (): void {
    $overview = openLinks();

    expect($overview->filter)->toBe(LinkFilter::All)
        ->and($overview->links)->toBe([])
        ->and($overview->panel)->toBeNull()
        ->and($overview->checkedAt)->toBeNull();
});

it('opens the first destination, or the one that is asked with the filter that holds it', function (): void {
    [$club, $shop] = [address('https://example.org/club'), address('https://example.org/winkel')];
    $joining = Link::factory()->toPage(Page::factory()->published()->at('/lid-worden')->create())->create();
    $unused = address('https://example.org/nergens');
    pageLinking('Teams', [heroTo($club, 'a'), heroTo($shop, 'b'), heroTo($joining, 'c', 'Word lid')]);

    expect(openLinks()->panel?->link->id)->toBe($club->id)
        ->and(openLinks(link: $shop->id)->panel?->link->id)->toBe($shop->id)
        ->and(openLinks(link: $shop->id)->filter)->toBe(LinkFilter::External)
        ->and(openLinks(link: $joining->id)->filter)->toBe(LinkFilter::Internal)
        ->and(openLinks(link: $joining->id)->panel?->places[0]->text)->toBe('Word lid')
        ->and(openLinks(LinkFilter::External, $joining->id)->panel?->link->id)->toBe($joining->id)
        ->and(openLinks(link: $unused->id)->panel?->link->pages)->toBe(0)
        ->and(openLinks(link: $unused->id)->panel?->places)->toBe([])
        ->and(openLinks(link: missingId())->panel?->link->id)->toBe($club->id);
});

it('says of every destination how it stands and why', function (): void {
    $gone = address('https://example.org/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $refuses = address('https://example.org/slot', LinkCheckStatus::CannotCheck, LinkProblem::Refused);
    $failedOnce = address('https://example.org/traag', LinkCheckStatus::Works, LinkProblem::Timeout);
    $works = address('https://example.org/club');
    $binned = Page::factory()->published()->at('/oud')->create(['title' => 'Oud']);
    $toBinned = Link::factory()->toPage($binned)->create();
    $toDraft = Link::factory()->toPage(Page::factory()->at('/straks')->create(['title' => 'Straks']))->create();
    $target = Page::factory()->published()->at('/over')->withStrips([storedStrip('hero', ['kop' => 'Wie wij zijn'], id: 's1')])->create(['title' => 'Over ons']);
    $toStrip = Link::factory()->toStrip($target, 's1')->create();
    $toGoneStrip = Link::factory()->toStrip($target, 's9')->create();
    $binned->delete();

    $all = [$gone, $refuses, $failedOnce, $works, $toBinned, $toDraft, $toStrip, $toGoneStrip];
    pageLinking('Teams', array_map(static fn (Link $link): array => heroTo($link, 's'.$link->id), $all));

    $rows = array_column(openLinks(LinkFilter::All)->links, null, 'id');
    $stands = static fn (Link $link): array => [$rows[$link->id]->standing, $rows[$link->id]->problem];

    expect($stands($gone))->toBe([LinkStanding::Broken, 'not_found'])
        ->and($stands($refuses))->toBe([LinkStanding::CannotCheck, 'refused'])
        ->and($stands($failedOnce))->toBe([LinkStanding::Works, 'timeout'])
        ->and($stands($works))->toBe([LinkStanding::Works, null])
        ->and($stands($toBinned))->toBe([LinkStanding::InBin, 'in_bin'])
        ->and($rows[$toBinned->id]->page?->title)->toBe('Oud')
        ->and($stands($toDraft))->toBe([LinkStanding::Draft, null])
        ->and($stands($toStrip))->toBe([LinkStanding::Works, null])
        ->and($rows[$toStrip->id]->strip?->label)->toBe('Hero')
        ->and($rows[$toStrip->id]->scope)->toBe(LinkScope::Site)
        ->and($stands($toGoneStrip))->toBe([LinkStanding::Gone, 'strip_gone'])
        ->and($rows[$toGoneStrip->id]->strip)->toBeNull();
});

it('names the redirects that send their visitors to the open destination', function (): void {
    $joining = Page::factory()->published()->at('/lid-worden')->create();
    Redirect::factory()->at('/inschrijven')->toPage($joining)->create();
    $link = Link::query()->withKey(LinkTarget::page($joining->id)->key())->sole();
    pageLinking('Teams', [heroTo($link, 'a')]);

    $redirects = openLinks(link: $link->id)->panel->redirects ?? [];

    expect($redirects)->toHaveCount(1)
        ->and($redirects[0]->from->value)->toBe('/inschrijven');
});

it('offers the published pages with an address to replace the open destination by, while it stands on a page', function (): void {
    Page::factory()->published()->at('/')->create(['title' => 'Home']);
    Page::factory()->at('/concept')->create(['title' => 'Concept']);
    Page::factory()->published()->at('/contact')->create(['title' => 'Contact', 'position' => 1]);
    $link = address('https://example.org/club');
    pageLinking('Teams', [heroTo($link, 'a')]);
    $alone = address('https://example.org/alleen');

    expect(array_map(static fn (PageNode $page): string => $page->title, openLinks(link: $link->id)->panel->destinations ?? []))->toBe(['Home', 'Contact'])
        ->and(openLinks(link: $alone->id)->panel?->destinations)->toBe([]);
});

it('lists every page in the order of the menu with its links, articles under their overview', function (): void {
    $club = address('https://example.org/club');
    $gone = address('/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $joining = Link::factory()->toPage(Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden', 'position' => 3]))->create();
    $mail = Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'info@site.example', 'target_key' => 'mail']);
    pageLinking('Teams', [heroTo($club, 'a'), heroTo($joining, 'b'), heroTo($gone, 'c'), heroTo($mail, 'd')])->update(['position' => 2]);
    $overview = newsOverview();
    $overview->update(['position' => 1, 'title' => 'Nieuws']);
    pageLinking('Open dag', [heroTo($club, 'a')], [heroTo($club, 'a'), heroTo($club, 'b')])->update(['parent_id' => $overview->id, 'collection' => 'nieuws']);

    expect(linkPages(openLinks(view: LinkView::Pages)))->toBe([
        'Nieuws' => [0, 0, 0],
        'Open dag' => [0, 2, 0],
        'Teams' => [1, 1, 1],
        'Lid worden' => [0, 0, 0],
    ])
        ->and(array_keys(linkPages(openLinks(LinkFilter::Broken, view: LinkView::Pages))))->toBe(['Teams'])
        ->and(array_keys(linkPages(openLinks(LinkFilter::External, view: LinkView::Pages))))->toBe(['Open dag', 'Teams']);
});

it('opens a page with every link on it, and lets a filter that hides it give way', function (): void {
    [$club, $mail] = [address('https://example.org/club'), Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'info@site.example', 'target_key' => 'mail'])];
    $gone = address('/weg', LinkCheckStatus::Broken, LinkProblem::NotFound);
    $teams = pageLinking('Teams', [heroTo($club, 'a', 'De club'), heroTo($mail, 'b', 'Mail ons')]);
    $agenda = pageLinking('Agenda', [heroTo($gone, 'a', 'Weg')]);

    $open = openLinks(view: LinkView::Pages, page: $teams->id);

    expect($open->openPage)->toBe($teams->id)
        ->and(array_map(static fn (LinkOnPage $each): array => [$each->place->text, $each->link->id], $open->onPage))->toBe([['De club', $club->id], ['Mail ons', $mail->id]])
        ->and(openLinks(LinkFilter::Broken, view: LinkView::Pages, page: $agenda->id)->filter)->toBe(LinkFilter::Broken)
        ->and(openLinks(LinkFilter::Broken, view: LinkView::Pages, page: $teams->id)->filter)->toBe(LinkFilter::All)
        ->and(openLinks(LinkFilter::Broken, view: LinkView::Pages, page: $teams->id)->openPage)->toBe($teams->id)
        ->and(openLinks(LinkFilter::Broken, view: LinkView::Pages, page: missingId())->openPage)->toBeNull()
        ->and(openLinks(view: LinkView::Pages)->openPage)->toBeNull()
        ->and(openLinks(view: LinkView::Pages)->panel)->toBeNull();
});

it('says since when every address is checked, and whether a round runs', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-15 03:10:00'));
    $old = address('https://example.org/1');
    $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00'));
    $new = address('https://example.org/2');
    $never = Link::factory()->create(['url' => 'https://example.org/3', 'target_key' => 'never']);
    pageLinking('Teams', [heroTo($old, 'a'), heroTo($new, 'b'), heroTo($never, 'c')]);

    expect(openLinks()->checkedAt)->toEqual(CarbonImmutable::parse('2026-12-15 03:10:00'))
        ->and(openLinks()->checkingSince)->toBeNull();

    StartLinkCheck::claim();

    expect(openLinks()->checkingSince)->toEqual(CarbonImmutable::parse('2026-12-16 12:00:00'));
});

it('reads the screen with the same number of queries, however many links and pages there are', function (LinkView $view): void {
    $target = Page::factory()->published()->at('/over')->withStrips([storedStrip('hero', ['kop' => 'Wie wij zijn'], id: 's1')])->create();
    $more = static function (string $name) use ($target): Page {
        return pageLinking($name, [
            heroTo(address("https://example.org/{$name}"), 'a'),
            heroTo(Link::factory()->toPage(Page::factory()->published()->at("/{$name}-doel")->create())->create(), 'b'),
            heroTo(Link::factory()->toFile(Media::factory()->document()->create())->create(), 'c'),
            heroTo(Link::factory()->toStrip($target, "s-{$name}")->create(), 'd'),
        ]);
    };
    $page = $more('een');
    $count = 0;
    DB::listen(static function (QueryExecuted $query) use (&$count): void {
        $count++;
    });

    openLinks(view: $view, page: $page->id);
    $few = $count;

    foreach (range(1, 8) as $number) {
        $more("pagina-{$number}");
    }

    $count = 0;
    openLinks(view: $view, page: $page->id);

    expect($count)->toBe($few)->and($few)->toBeLessThan(16);
})->with([LinkView::Destinations, LinkView::Pages]);
