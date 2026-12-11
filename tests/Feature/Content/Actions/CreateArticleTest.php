<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\CreateArticle;
use Made\CmsPackage\Content\Data\NewArticle;
use Made\CmsPackage\Content\Enums\PagePlace;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Events\PageCreated;
use Made\CmsPackage\Content\Exceptions\ArticlePhotoRefused;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
    $this->editor = Editor::factory()->create();
});

/**
 * A new article of the fixture collection "nieuws", by the editor of the test.
 */
function newArticle(string $title = 'Open dag', ?string $slug = null, ?int $photoId = null, ?string $summary = null, string $collection = 'nieuws', ?int $categoryId = null): NewArticle
{
    return new NewArticle($collection, $title, $slug, $photoId, $summary, $categoryId, test()->editor->id);
}

it('creates a draft article under the overview page, at its address, by the editor who creates it', function (): void {
    $article = CreateArticle::run(newArticle('De *open* dag'));

    $stored = Page::query()->with('route')->findOrFail($article->id);

    expect($article->route?->path)->toBe('/nieuws/de-open-dag')
        ->and($stored->route?->path)->toBe('/nieuws/de-open-dag')
        ->and($stored->collection)->toBe('nieuws')
        ->and($stored->parent_id)->toBe($this->overview->id)
        ->and($stored->title)->toBe('De *open* dag')
        ->and($stored->slug)->toBe('de-open-dag')
        ->and($stored->status)->toBe(PageStatus::Draft)
        ->and($stored->type)->toBeNull()
        ->and($stored->in_menu)->toBeFalse()
        ->and($stored->author_id)->toBe($this->editor->id)
        ->and($stored->author_shown)->toBeTrue()
        ->and($stored->created_by)->toBe($this->editor->id)
        ->and($stored->updated_by)->toBe($this->editor->id)
        ->and($stored->dated_at)->toBeNull()
        ->and($stored->photo_id)->toBeNull()
        ->and($stored->summary)->toBeNull();
});

it('starts the article with the strips its collection starts with, as a draft', function (): void {
    $article = CreateArticle::run(newArticle());

    $stored = Page::query()->findOrFail($article->id);
    $draft = $stored->draft_strips ?? [];

    expect(array_column($draft, 'type'))->toBe(['hero'])
        ->and($draft[0]['id'] ?? null)->toBeUuid()
        ->and($stored->strips)->toBe([])
        ->and($stored->draft_started_at)->not->toBeNull()
        ->and($stored->draft_strips)->toBeStoredAs($article->draft_strips);
});

it('starts an article empty when its collection starts with no strips', function (): void {
    useCollectionsWith(new InlineCollection('nieuws'));

    $article = CreateArticle::run(newArticle());

    expect(Page::query()->findOrFail($article->id)->draft_strips)->toBeNull();
});

it('takes the slug the editor typed', function (): void {
    $article = CreateArticle::run(newArticle('Open dag op zondag', slug: 'open-dag'));

    expect($article->route?->path)->toBe('/nieuws/open-dag')
        ->and(Page::query()->findOrFail($article->id)->slug)->toBe('open-dag');
});

it('gives the article its photo and its summary, the photo with its place in the usage', function (): void {
    $photo = Media::factory()->create();

    $article = CreateArticle::run(newArticle(photoId: $photo->id, summary: '  Kom een   balletje slaan.  '));

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->photo_id)->toBe($photo->id)
        ->and($stored->summary)->toBe('Kom een balletje slaan.')
        ->and(MediaUsage::query()->onPage($article)->where('field', PagePlace::Photo->value)->value('media_id'))->toBe($photo->id)
        ->and($stored->collection)->toBe('nieuws')
        ->and(array_column($stored->draft_strips ?? [], 'type'))->toBe(['hero']);
});

it('gives the article the category the editor chose, and none without a choice', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();

    $article = CreateArticle::run(newArticle(categoryId: $youth->id));
    $other = CreateArticle::run(newArticle('Uitslagen'));

    expect(Page::query()->findOrFail($article->id)->category_id)->toBe($youth->id)
        ->and(Page::query()->findOrFail($other->id)->category_id)->toBeNull();
});

it('refuses a category that is gone or of another collection, and stores nothing', function (Closure $category): void {
    expect(fn () => CreateArticle::run(newArticle(categoryId: $category())))->toThrow(CategoryNotFound::class);

    expect(Page::query()->count())->toBe(1);
})->with([
    'gone' => [fn (): int => missingId()],
    'of another collection' => [fn (): int => Category::factory()->inCollection('blog')->create()->id],
]);

it('stays out of the tree and the menus, and leaves the places of the pages of the tree', function (): void {
    $agenda = Page::factory()->under($this->overview)->at('/nieuws/agenda')->create(['position' => 0]);

    $article = CreateArticle::run(newArticle());

    expect(Page::query()->inTree()->whereKey($article->id)->exists())->toBeFalse()
        ->and(MenuItem::query()->where('page_id', $article->id)->exists())->toBeFalse()
        ->and(Page::query()->findOrFail($agenda->id)->position)->toBe(0);
});

it('tells once, after the article is stored, that a page was created', function (): void {
    Event::fake([PageCreated::class]);

    $article = CreateArticle::run(newArticle());

    Event::assertDispatchedTimes(PageCreated::class, 1);
    Event::assertDispatched(PageCreated::class, static fn (PageCreated $event): bool => $event->page->is($article)
        && $event->page->collection === 'nieuws');
});

it('takes an address a redirect held: the article wins it', function (): void {
    Redirect::factory()->at('/nieuws/open-dag')->toUrl('https://www.nttb.nl')->create();

    $article = CreateArticle::run(newArticle());

    expect($article->route?->path)->toBe('/nieuws/open-dag')
        ->and(Redirect::query()->count())->toBe(0);
});

it('refuses an address another page has, with that address, and stores nothing', function (): void {
    Event::fake([PageCreated::class]);
    Page::factory()->article($this->overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    try {
        CreateArticle::run(newArticle());
        $this->fail('The address was not refused.');
    } catch (PagePathTaken $taken) {
        expect($taken->path->value)->toBe('/nieuws/open-dag');
    }

    expect(Page::query()->count())->toBe(2)
        ->and(Route::query()->count())->toBe(2);
    Event::assertNotDispatched(PageCreated::class);
});

it('refuses the address when another request takes it at the same moment, and stores nothing of its own', function (): void {
    Event::fake([PageCreated::class]);
    claimAddressFirst();

    expect(fn () => CreateArticle::run(newArticle()))->toThrow(PagePathTaken::class);

    expect(Page::query()->count())->toBe(1)
        ->and(Route::query()->where('routable_id', '!=', missingId())->count())->toBe(1);
    Event::assertNotDispatched(PageCreated::class);
});

it('refuses a photo a shared link cannot show and stores nothing', function (Closure $photo): void {
    Event::fake([PageCreated::class]);

    expect(fn () => CreateArticle::run(newArticle(photoId: $photo(), summary: 'Kom langs.')))->toThrow(ArticlePhotoRefused::class);

    expect(Page::query()->count())->toBe(1)
        ->and(Route::query()->count())->toBe(1)
        ->and(MediaUsage::query()->count())->toBe(0);
    Event::assertNotDispatched(PageCreated::class);
})->with([
    'a document' => [fn (): int => Media::factory()->document()->create()->id],
    'a file that is gone' => [fn (): int => missingId()],
]);

it('refuses a summary longer than Google shows and stores nothing', function (): void {
    expect(fn () => CreateArticle::run(newArticle(summary: str_repeat('a', 156))))->toThrow(ArticleSummaryTooLong::class);

    expect(Page::query()->count())->toBe(1)
        ->and(Route::query()->count())->toBe(1);
});

it('refuses an article while no page lists the articles of the collection', function (): void {
    $this->overview->update(['type' => null]);

    expect(fn () => CreateArticle::run(newArticle()))->toThrow(OverviewPageMissing::class);

    expect(Page::query()->count())->toBe(1);
});

it('refuses an article when the overview page is deleted while it is made, and stores nothing', function (): void {
    $deleted = false;
    Page::retrieved(function (Page $page) use (&$deleted): void {
        if (! $deleted && $page->is($this->overview)) {
            $deleted = true;
            DB::table('cms_pages')->where('id', $page->id)->update(['deleted_at' => now()]);
        }
    });

    expect(fn () => CreateArticle::run(newArticle()))->toThrow(OverviewPageMissing::class);

    expect(Page::query()->withTrashed()->count())->toBe(1);
});

it('refuses a collection the site does not define', function (): void {
    CreateArticle::run(newArticle(collection: 'blog'));
})->throws(UnknownCollection::class);
