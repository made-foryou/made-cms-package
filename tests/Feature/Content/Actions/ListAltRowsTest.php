<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\ListAltRows;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Data\AltRow;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * A published page at this place in the menu with a hero strip for every image, the places of its files stored.
 */
function pageWithImages(string $title, int $position, Media ...$images): Page
{
    $page = Page::factory()->published()->atPosition($position)->withStrips(array_map(
        static fn (Media $image): array => storedStrip('hero', ['kop' => $title, 'foto' => $image->id]),
        $images,
    ))->create(['title' => $title]);
    SyncMediaUsage::run($page);

    return $page;
}

/**
 * @return list<int>
 */
function altRowIds(): array
{
    return array_map(static fn (AltRow $row): int => $row->id, ListAltRows::run()->rows);
}

it('puts the images on the most pages first, then by their first page in menu order, then the newest, and those on no page last', function (): void {
    [$onB, $onBoth, $onA, $nowhere, $nowhereNewer, $onBNewer] = Media::factory()->count(6)->create()->all();
    $a = pageWithImages('Onze teams', 1, $onBoth, $onA);
    $b = pageWithImages('Locatie', 2, $onB, $onBoth, $onBNewer);

    expect(altRowIds())->toBe([$onBoth->id, $onA->id, $onBNewer->id, $onB->id, $nowhereNewer->id, $nowhere->id])
        ->and(ListAltRows::run()->find($onBoth->id)?->pages)->toBe([$a->id, $b->id])
        ->and(ListAltRows::run()->find($onBoth->id)?->firstPage)->toBe('Onze teams')
        ->and(ListAltRows::run()->find($nowhere->id)?->isOrphan())->toBeTrue();
});

it('counts a page in every version and by its share image, never a page in the bin', function (): void {
    [$inDraft, $shared, $binned] = Media::factory()->count(3)->create()->all();
    $draft = Page::factory()->published()->atPosition(1)->withDraft([storedStrip('hero', ['foto' => $inDraft->id])])->create();
    $share = Page::factory()->atPosition(2)->withShareImage($shared)->create();
    $bin = Page::factory()->published()->withStrips([storedStrip('hero', ['foto' => $binned->id])])->deletedAt(now())->create();

    foreach ([$draft, $share, $bin] as $page) {
        SyncMediaUsage::run($page);
    }

    $rows = ListAltRows::run();

    expect($rows->find($inDraft->id)?->pages)->toBe([$draft->id])
        ->and($rows->find($shared->id)?->pages)->toBe([$share->id])
        ->and($rows->find($binned->id)?->pages)->toBe([]);
});

it('counts an article as a page, after the overview it is under, with its collection', function (): void {
    useCollections();
    [$onArticle, $onPage, $onBoth] = Media::factory()->count(3)->create()->all();
    $overview = Page::factory()->published()->atPosition(1)->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);
    $article = Page::factory()->article($overview)->published()->withStrips([
        storedStrip('hero', ['foto' => $onArticle->id]),
        storedStrip('hero', ['foto' => $onBoth->id]),
    ])->create(['title' => 'De *open* dag']);
    SyncMediaUsage::run($article);
    $page = pageWithImages('Locatie', 2, $onPage, $onBoth);

    $rows = ListAltRows::run();

    expect($rows->find($onArticle->id)?->isOrphan())->toBeFalse()
        ->and($rows->find($onArticle->id)?->pages)->toBe([$article->id])
        ->and($rows->find($onArticle->id)?->firstPage)->toBe('De *open* dag')
        ->and($rows->find($onArticle->id)?->firstPageCollection)->toBe('nieuws')
        ->and($rows->find($onBoth->id)?->pages)->toBe([$article->id, $page->id])
        ->and($rows->find($onPage->id)?->firstPage)->toBe('Locatie')
        ->and($rows->find($onPage->id)?->firstPageCollection)->toBeNull()
        ->and(altRowIds())->toBe([$onBoth->id, $onArticle->id, $onPage->id]);
});

it('tells how the alt text of every image stands, and leaves documents and videos out', function (): void {
    $missing = Media::factory()->create(['name' => 'img-4821']);
    $named = Media::factory()->withAlt('IMG_4821.jpg')->create(['name' => 'img-4821']);
    $described = Media::factory()->withAlt('Het eerste team')->create();
    $decorative = Media::factory()->decorative()->create();
    Media::factory()->document()->create();
    Media::factory()->video()->create();

    $rows = ListAltRows::run();

    expect(count($rows->rows))->toBe(4)
        ->and($rows->find($missing->id)?->standing)->toBe(AltStanding::Missing)
        ->and($rows->find($named->id)?->standing)->toBe(AltStanding::FileName)
        ->and($rows->find($described->id)?->standing)->toBe(AltStanding::Described)
        ->and($rows->find($decorative->id)?->standing)->toBe(AltStanding::Decorative)
        ->and($rows->work())->toBe(2);
});

it('reads every image with a fixed number of queries', function (): void {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ListAltRows::run();

        return count(DB::getQueryLog());
    };

    pageWithImages('Onze teams', 1, Media::factory()->create());
    $few = $count();

    pageWithImages('Locatie', 2, ...Media::factory()->count(4)->create()->all());
    useCollections();
    $overview = newsOverview();

    foreach (Media::factory()->count(3)->create()->all() as $image) {
        SyncMediaUsage::run(Page::factory()->article($overview)->published()->withStrips([storedStrip('hero', ['foto' => $image->id])])->create());
    }

    expect($count())->toBe($few);
});
