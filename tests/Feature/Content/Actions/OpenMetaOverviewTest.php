<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\ListAttentionByPage;
use Made\CmsPackage\Content\Actions\OpenMetaOverview;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\MetaRoundPlace;
use Made\CmsPackage\Content\Data\MetaRow;
use Made\CmsPackage\Content\Data\MetaSearch;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\MetaFilter;
use Made\CmsPackage\Content\Enums\PageKind;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://example.test', 'app.name' => 'TTV Merwestad']);
});

/**
 * Four pages in menu order: A without a description, B in order, C with a title that is too long, D without one.
 *
 * @return array{a: Page, b: Page, c: Page, d: Page}
 */
function metaSite(): array
{
    return [
        'a' => Page::factory()->published()->at('/a')->atPosition(1)->create(['title' => 'A']),
        'b' => Page::factory()->published()->at('/b')->atPosition(2)->withMeta('B', 'Een omschrijving van B.')->create(['title' => 'B']),
        'c' => Page::factory()->published()->at('/c')->atPosition(3)->withMeta(str_repeat('c', 61), 'Een omschrijving van C.')->create(['title' => 'C']),
        'd' => Page::factory()->published()->at('/d')->atPosition(4)->create(['title' => 'D']),
    ];
}

it('opens at the pages without a description and the first point', function (): void {
    ['a' => $a, 'c' => $c] = metaSite();

    $overview = OpenMetaOverview::run(new MetaSearch);

    expect($overview->filter)->toBe(MetaFilter::Missing)
        ->and(array_map(static fn (MetaRow $row): string => $row->name, $overview->listed()))->toBe(['A', 'D'])
        ->and($overview->offered())->toBe(MetaFilter::cases())
        ->and($overview->points())->toBe(3)
        ->and($overview->shown())->toBe(4)
        ->and($overview->finished())->toBeFalse()
        ->and($overview->panel?->row->id)->toBe($a->id)
        ->and($overview->panel?->place)->toEqual(new MetaRoundPlace(position: 1, total: 3, done: 0, next: $c->id));
});

it('keeps a filter asked for while it counts a page, and gives way otherwise', function (?MetaFilter $asked, MetaFilter $shown): void {
    Page::factory()->published()->at('/a')->create();
    Page::factory()->published()->at('/b')->withMeta('B', 'Een omschrijving.')->create();

    expect(OpenMetaOverview::run(new MetaSearch(filter: $asked))->filter)->toBe($shown);
})->with([
    'in order' => [MetaFilter::Ok, MetaFilter::Ok],
    'all' => [MetaFilter::All, MetaFilter::All],
    'long, which counts nothing' => [MetaFilter::Long, MetaFilter::Missing],
    'none' => [null, MetaFilter::Missing],
]);

it('opens at the texts that are too long once every page has a description', function (): void {
    Page::factory()->published()->at('/b')->withMeta('B', str_repeat('b', 156))->create();

    expect(OpenMetaOverview::run(new MetaSearch)->filter)->toBe(MetaFilter::Long);
});

it('is finished when every page Google shows is in order, with no page open', function (): void {
    Page::factory()->published()->at('/b')->withMeta('B', 'Een omschrijving.')->create();
    Page::factory()->at('/concept')->create();

    $overview = OpenMetaOverview::run(new MetaSearch);

    expect($overview->filter)->toBe(MetaFilter::Ok)
        ->and($overview->offered())->toBe([MetaFilter::Ok, MetaFilter::All])
        ->and($overview->finished())->toBeTrue()
        ->and($overview->panel)->toBeNull();
});

it('lists all pages when Google shows none', function (): void {
    Page::factory()->at('/concept')->create();

    $overview = OpenMetaOverview::run(new MetaSearch);

    expect($overview->filter)->toBe(MetaFilter::All)
        ->and($overview->shown())->toBe(0)
        ->and($overview->finished())->toBeFalse()
        ->and($overview->panel)->toBeNull();
});

it('opens a point at its place in the round, counting those done and those passed by', function (): void {
    ['c' => $c, 'd' => $d] = metaSite();

    $panel = OpenMetaOverview::run(new MetaSearch(pageId: $c->id, done: 1))->panel;

    expect($panel?->row->id)->toBe($c->id)
        ->and($panel?->place)->toEqual(new MetaRoundPlace(position: 3, total: 4, done: 1, next: $d->id))
        ->and($panel?->place?->left())->toBe(3);
});

it('opens a page that is no point on its own', function (Closure $page): void {
    metaSite();
    $other = $page();

    $panel = OpenMetaOverview::run(new MetaSearch(pageId: $other->id))->panel;

    expect($panel?->row->id)->toBe($other->id)
        ->and($panel?->place)->toBeNull();
})->with([
    'in order' => [static fn (): Page => Page::factory()->published()->at('/e')->withMeta('E', 'Een omschrijving.')->create()],
    'a draft' => [static fn (): Page => Page::factory()->at('/f')->create()],
]);

it('opens the first point for a page that is not there, and counts the points done at most every page', function (): void {
    ['a' => $a] = metaSite();

    $overview = OpenMetaOverview::run(new MetaSearch(pageId: missingId(), done: 999));

    expect($overview->panel?->row->id)->toBe($a->id)
        ->and($overview->done)->toBe(4)
        ->and($overview->panel?->place?->position)->toBe(5)
        ->and($overview->panel?->place?->total)->toBe(7);
});

it('gives the open page its own title, the title without one and what Google shows', function (): void {
    ['c' => $c, 'a' => $a] = metaSite();

    $c = OpenMetaOverview::run(new MetaSearch(pageId: $c->id))->panel;
    $a = OpenMetaOverview::run(new MetaSearch(pageId: $a->id))->panel;

    expect($c?->ownTitle)->toBe(str_repeat('c', 61))
        ->and($c?->fallbackTitle)->toBe('C · TTV Merwestad')
        ->and($c?->meta->description)->toBe('Een omschrijving van C.')
        ->and($c?->meta->canonical)->toBe('https://example.test/c')
        ->and($a?->ownTitle)->toBeNull()
        ->and($a?->meta->title)->toBe('A · TTV Merwestad');
});

it('narrows the list, the filters, the round and their counts to the kind asked for', function (): void {
    useCollections();
    ['a' => $a] = metaSite();
    $overview = newsOverview();
    $overview->update(['meta_description' => 'Een omschrijving van het overzicht.']);
    $x = Page::factory()->article($overview)->published()->at('/nieuws/x')->datedAt(CarbonImmutable::parse('2026-12-08 10:00:00'))->create(['title' => 'X']);
    Page::factory()->article($overview)->published()->at('/nieuws/y')->datedAt(CarbonImmutable::parse('2026-12-01 10:00:00'))->create(['title' => 'Y', 'summary' => 'Wat er gebeurde.']);

    $articles = OpenMetaOverview::run(new MetaSearch(kind: PageKind::Article));
    $everything = OpenMetaOverview::run(new MetaSearch);

    expect($articles->kind)->toBe(PageKind::Article)
        ->and(array_map(static fn (MetaRow $row): string => $row->name, $articles->listed()))->toBe(['X'])
        ->and($articles->count(MetaFilter::All))->toBe(2)
        ->and($articles->points())->toBe(1)
        ->and($articles->panel?->row->id)->toBe($x->id)
        ->and($articles->panel?->place)->toEqual(new MetaRoundPlace(position: 1, total: 1, done: 0, next: null))
        ->and($articles->countKind(PageKind::Page))->toBe(5)
        ->and($articles->countKind(PageKind::Article))->toBe(2)
        ->and($everything->kind)->toBeNull()
        ->and($everything->points())->toBe(4)
        ->and($everything->panel?->row->id)->toBe($a->id);
});

it('gives way to every page when the kind asked for counts none', function (): void {
    metaSite();

    $overview = OpenMetaOverview::run(new MetaSearch(kind: PageKind::Article));

    expect($overview->kind)->toBeNull()
        ->and($overview->countKind(PageKind::Article))->toBe(0)
        ->and($overview->count(MetaFilter::All))->toBe(4);
});

it('opens an article with its own description apart from the one Google gets without', function (): void {
    useCollections();
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/y')->create(['title' => 'Y', 'summary' => 'Wat er gebeurde.']);

    $panel = OpenMetaOverview::run(new MetaSearch(pageId: $article->id))->panel;

    expect($panel?->row->id)->toBe($article->id)
        ->and($panel?->ownDescription)->toBeNull()
        ->and($panel?->fallbackDescription)->toBe('Wat er gebeurde.')
        ->and($panel?->meta->description)->toBe('Wat er gebeurde.');
});

it('proposes a description only when the open page needs one', function (): void {
    useStripTypes();
    $strips = [storedStrip('hero', ['intro' => 'We trainen op dinsdag en donderdag in Mountain Network.'])];
    $without = Page::factory()->published()->at('/zonder')->withStrips($strips)->create();
    $with = Page::factory()->published()->at('/met')->withStrips($strips)->withMeta('Met', 'Een omschrijving.')->create();

    expect(OpenMetaOverview::run(new MetaSearch(pageId: $without->id))->panel?->suggestion?->text)
        ->toBe('We trainen op dinsdag en donderdag in Mountain Network.')
        ->and(OpenMetaOverview::run(new MetaSearch(pageId: $with->id))->panel?->suggestion)->toBeNull();
});

it('counts as points exactly the pages that ask attention for their title or description', function (): void {
    metaSite();
    Page::factory()->published()->at('/e')->withMeta('E', str_repeat('e', 156))->create(['title' => 'E']);
    Page::factory()->published()->noindex()->at('/f')->create(['title' => 'F']);

    $points = array_map(static fn (MetaRow $row): int => $row->id, OpenMetaOverview::run(new MetaSearch)->rows->round());
    $attention = ListAttentionByPage::run();
    $meta = [AttentionReason::MetaDescriptionMissing, AttentionReason::MetaTitleTooLong, AttentionReason::MetaDescriptionTooLong];
    $asking = Page::query()->pluck('id')->filter(static fn (int $id): bool => array_filter(
        $attention->of($id)->items,
        static fn (AttentionItem $item): bool => in_array($item->reason, $meta, true),
    ) !== [])->values()->all();

    expect($points)->toEqualCanonicalizing($asking)->toHaveCount(4);
});

it('reads a fixed number of times, however many pages and articles there are', function (int $count): void {
    useCollections();
    $overview = newsOverview();

    for ($i = 0; $i < $count; $i++) {
        Page::factory()->published()->at('/pagina-'.$i)->create();
        Page::factory()->article($overview)->published()->at('/nieuws/bericht-'.$i)->create();
    }

    DB::enableQueryLog();
    OpenMetaOverview::run(new MetaSearch);

    expect(DB::getQueryLog())->toHaveCount(8);
})->with([3, 30]);
