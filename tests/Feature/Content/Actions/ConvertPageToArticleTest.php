<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ConvertPageToArticle;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageToArticle;
use Made\CmsPackage\Content\Enums\ConversionRefusal;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\SitemapCause;
use Made\CmsPackage\Content\Events\PageConvertedToArticle;
use Made\CmsPackage\Content\Events\PageMoved;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PageNotConvertible;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\PageVersion;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;
use Made\CmsPackage\Content\Models\Sitemap;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

/**
 * Converts a page into an article of the fixture collection "nieuws".
 */
function convert(Page $page, string $collection = 'nieuws'): Page
{
    return ConvertPageToArticle::run(new PageToArticle($page->id, $collection));
}

it('makes a page under the overview page an article at the same address, with its versions, strips, usage and meta', function (): void {
    $strips = [storedStrip('hero', ['titel' => 'Open dag'])];
    $page = Page::factory()->published()->under($this->overview)->at('/nieuws/open-dag')->withStrips($strips)->withDraft($strips)
        ->withMeta('Open dag bij de club', 'Kom kijken op zaterdag.')->hidden()
        ->create(['title' => 'Open dag', 'slug' => 'open-dag', 'in_menu' => false]);
    PageVersion::factory()->for($page)->number(1)->create();
    MediaUsage::factory()->create(['page_id' => $page->id]);
    LinkUsage::factory()->create(['page_id' => $page->id]);

    $article = convert($page);

    $stored = Page::query()->with('route')->findOrFail($page->id);

    expect($article->id)->toBe($page->id)
        ->and($stored->collection)->toBe('nieuws')
        ->and($stored->parent_id)->toBe($this->overview->id)
        ->and($stored->route?->path)->toBe('/nieuws/open-dag')
        ->and($stored->status)->toBe(PageStatus::Published)
        ->and($stored->strips)->toBeStoredAs($page->strips)
        ->and($stored->draft_strips)->toBeStoredAs($page->draft_strips)
        ->and($stored->meta_title)->toBe('Open dag bij de club')
        ->and($stored->meta_description)->toBe('Kom kijken op zaterdag.')
        ->and($stored->hidden)->toBeTrue()
        ->and(PageVersion::query()->ofPage($page)->count())->toBe(1)
        ->and(MediaUsage::query()->where('page_id', $page->id)->count())->toBe(1)
        ->and(LinkUsage::query()->where('page_id', $page->id)->count())->toBe(1)
        ->and(Redirect::query()->count())->toBe(0);
});

it('gives an article no author, no page type and the fields of a new article', function (): void {
    $writer = Editor::factory()->create();
    $page = Page::factory()->under($this->overview)->at('/nieuws/team')->create(['slug' => 'team', 'type' => 'team', 'created_by' => $writer->id]);

    convert($page);

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->author_id)->toBeNull()
        ->and($stored->author_shown)->toBeTrue()
        ->and($stored->type)->toBeNull()
        ->and($stored->summary)->toBeNull()
        ->and($stored->photo_id)->toBeNull()
        ->and($stored->category_id)->toBeNull()
        ->and($stored->featured)->toBeFalse()
        ->and($stored->created_by)->toBe($writer->id)
        ->and($stored->updated_by)->toBeNull();
});

it('dates a live page by the oldest version it kept', function (): void {
    $page = Page::factory()->published()->under($this->overview)->at('/nieuws/open-dag')
        ->create(['slug' => 'open-dag', 'published_at' => CarbonImmutable::parse('2026-11-30 10:00:00')]);
    PageVersion::factory()->for($page)->number(4)->create(['published_at' => CarbonImmutable::parse('2026-03-02 09:15:00')]);
    PageVersion::factory()->for($page)->number(3)->create(['published_at' => CarbonImmutable::parse('2026-02-01 14:30:00')]);
    PageVersion::factory()->for($page)->number(5)->create(['published_at' => CarbonImmutable::parse('2026-11-30 10:00:00')]);

    convert($page);

    expect(Page::query()->findOrFail($page->id)->dated_at?->toDateTimeString())->toBe('2026-02-01 14:30:00');
});

it('dates a live page without versions by its last publication', function (): void {
    $page = Page::factory()->published()->under($this->overview)->at('/nieuws/open-dag')
        ->create(['slug' => 'open-dag', 'published_at' => CarbonImmutable::parse('2026-05-04 08:00:00')]);

    convert($page);

    expect(Page::query()->findOrFail($page->id)->dated_at?->toDateTimeString())->toBe('2026-05-04 08:00:00');
});

it('leaves a draft without a date, which its first publication gives it', function (): void {
    $page = Page::factory()->under($this->overview)->at('/nieuws/concept')->create(['slug' => 'concept']);

    convert($page);

    expect(Page::query()->findOrFail($page->id)->dated_at)->toBeNull();
});

it('moves a page from elsewhere under the overview page, leaving a redirect at the address it left', function (): void {
    $club = Page::factory()->published()->at('/club')->create(['slug' => 'club']);
    $page = Page::factory()->published()->under($club)->at('/club/jubileum')->create(['slug' => 'jubileum']);
    Event::fake([PageMoved::class, PageConvertedToArticle::class]);

    convert($page);

    $stored = Page::query()->with('route')->findOrFail($page->id);
    $redirect = Redirect::query()->with(['route', 'link'])->sole();

    expect($stored->parent_id)->toBe($this->overview->id)
        ->and($stored->collection)->toBe('nieuws')
        ->and($stored->route?->path)->toBe('/nieuws/jubileum')
        ->and($redirect->route?->path)->toBe('/club/jubileum')
        ->and($redirect->link?->page_id)->toBe($page->id);

    Event::assertDispatched(PageMoved::class, fn (PageMoved $event): bool => $event->page->id === $page->id && $event->to->value === '/nieuws/jubileum');
});

it('moves a page that lies deeper under the overview page right under it', function (): void {
    $archive = Page::factory()->published()->under($this->overview)->at('/nieuws/archief')->create(['slug' => 'archief']);
    $page = Page::factory()->published()->under($archive)->at('/nieuws/archief/kampioen')->create(['slug' => 'kampioen']);

    convert($page);

    expect(Route::query()->ofPages()->atPath(PagePath::fromString('/nieuws/kampioen'))->value('routable_id'))->toBe($page->id)
        ->and(Redirect::query()->atPath(PagePath::fromString('/nieuws/archief/kampioen'))->exists())->toBeTrue();
});

it('takes the page out of the main menu, and the pages that stood beside it close up', function (): void {
    $first = Page::factory()->under($this->overview)->atPosition(0)->create();
    $page = Page::factory()->under($this->overview)->atPosition(1)->at('/nieuws/open-dag')->create(['slug' => 'open-dag', 'in_menu' => true]);
    $last = Page::factory()->under($this->overview)->atPosition(2)->create();

    convert($page);

    expect(Page::query()->findOrFail($page->id)->in_menu)->toBeFalse()
        ->and(Page::query()->inTree()->childrenOf($this->overview)->inMenuOrder()->get()->map(fn (Page $sibling): array => [$sibling->id, $sibling->position])->all())
        ->toBe([[$first->id, 0], [$last->id, 1]]);
});

it('takes the page out of every other menu the site names, which closes up', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $page = Page::factory()->under($this->overview)->at('/nieuws/open-dag')->inOtherMenu('footer', 1)->inOtherMenu('top-bar')->create(['slug' => 'open-dag']);
    $terms = Page::factory()->inOtherMenu('footer', 2)->create();

    convert($page);

    expect(MenuItem::query()->ofPage($page)->exists())->toBeFalse()
        ->and(MenuItem::query()->inMenu('footer')->inMenuOrder()->get()->map(fn (MenuItem $item): array => [$item->page_id, $item->position])->all())
        ->toBe([[$contact->id, 0], [$terms->id, 1]]);
});

it('passes over the row of a menu the site no longer names, as every menu does', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    $page = Page::factory()->under($this->overview)->at('/nieuws/open-dag')->inOtherMenu('footer')->inOtherMenu('sidebar')->create(['slug' => 'open-dag']);

    convert($page);

    expect(MenuItem::query()->ofPage($page)->pluck('menu')->all())->toBe(['sidebar']);
});

it('takes its tags away and keeps the tags', function (): void {
    $page = Page::factory()->under($this->overview)->at('/nieuws/open-dag')->withTags('Jeugd', 'Evenement')->create(['slug' => 'open-dag']);
    $other = Page::factory()->withTags('Jeugd')->create();

    convert($page);

    expect(PageTag::query()->ofPage($page)->exists())->toBeFalse()
        ->and(PageTag::query()->ofPage($other)->count())->toBe(1)
        ->and(Tag::query()->count())->toBe(2);
});

it('dispatches that the page became an article once the transaction commits', function (): void {
    Event::fake([PageConvertedToArticle::class]);
    $page = Page::factory()->under($this->overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    DB::transaction(function () use ($page): void {
        convert($page);

        Event::assertNotDispatched(PageConvertedToArticle::class);
    });

    Event::assertDispatched(PageConvertedToArticle::class, fn (PageConvertedToArticle $event): bool => $event->page->id === $page->id);
});

it('builds the sitemap again, which lists the article', function (): void {
    servePages();
    $this->withoutDefer();
    $page = Page::factory()->published()->under($this->overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    convert($page);

    $sitemap = Sitemap::query()->sole();

    expect($sitemap->cause)->toBe(SitemapCause::Converted)
        ->and($sitemap->page_id)->toBe($page->id)
        ->and($sitemap->xml)->toContain('/nieuws/open-dag</loc>');
});

it('refuses what it cannot convert', function (Closure $make, ConversionRefusal $reason): void {
    $page = $make($this->overview);

    expect(fn () => convert($page))->toThrow(fn (PageNotConvertible $refused) => expect($refused->reason)->toBe($reason));
})->with([
    'the home page' => [fn (Page $overview): Page => Page::factory()->published()->at('/')->create(['slug' => '']), ConversionRefusal::Home],
    'an article' => [fn (Page $overview): Page => Page::factory()->article($overview)->at('/nieuws/al')->create(['slug' => 'al']), ConversionRefusal::Article],
    'the overview page' => [fn (Page $overview): Page => $overview, ConversionRefusal::OverviewPage],
    'a page with a page under it' => [function (Page $overview): Page {
        $page = Page::factory()->under($overview)->at('/nieuws/archief')->create(['slug' => 'archief']);
        Page::factory()->under($page)->create();

        return $page;
    }, ConversionRefusal::HasChildren],
    'a page with a deleted page under it' => [function (Page $overview): Page {
        $page = Page::factory()->under($overview)->at('/nieuws/archief')->create(['slug' => 'archief']);
        Page::factory()->under($page)->deletedAt(CarbonImmutable::now())->create();

        return $page;
    }, ConversionRefusal::HasChildren],
    'a page whose address under the overview page is taken' => [function (Page $overview): Page {
        Page::factory()->under($overview)->at('/nieuws/jubileum')->create(['slug' => 'jubileum']);

        return Page::factory()->at('/jubileum')->create(['slug' => 'jubileum']);
    }, ConversionRefusal::AddressTaken],
]);

it('leaves a refused page as it was', function (): void {
    $page = Page::factory()->under($this->overview)->at('/nieuws/archief')->withTags('Jeugd')->inOtherMenu('footer')->create(['slug' => 'archief']);
    Page::factory()->under($page)->create();

    expect(fn () => convert($page))->toThrow(PageNotConvertible::class);

    expect(Page::query()->findOrFail($page->id)->collection)->toBeNull()
        ->and(PageTag::query()->ofPage($page)->count())->toBe(1)
        ->and(MenuItem::query()->ofPage($page)->count())->toBe(1);
});

it('refuses a page that is deleted or not there', function (): void {
    $deleted = Page::factory()->under($this->overview)->deletedAt(CarbonImmutable::now())->create();

    expect(fn () => convert($deleted))->toThrow(PageNotFound::class)
        ->and(fn () => ConvertPageToArticle::run(new PageToArticle(missingId(), 'nieuws')))->toThrow(PageNotFound::class);
});

it('refuses a collection the site does not have', function (): void {
    $page = Page::factory()->under($this->overview)->create();

    expect(fn () => convert($page, 'blog'))->toThrow(UnknownCollection::class);
});

it('refuses while no page lists the articles of the collection', function (): void {
    $this->overview->update(['type' => null]);
    $page = Page::factory()->create();

    expect(fn () => convert($page))->toThrow(OverviewPageMissing::class);
});
