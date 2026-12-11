<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ListArticles;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Data\ArticleFilter;
use Made\CmsPackage\Content\Data\ArticleList;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Enums\ArticleSelection;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

/**
 * @return list<int>
 */
function listedArticleIds(ArticleList $list): array
{
    return array_map(fn (ArticleDescription $article): int => $article->id, $list->articles);
}

/**
 * A live article of the fixture collection under the overview page, that appeared a number of days before 9 December.
 */
function articleOnSite(Page $overview, int $daysAgo = 1): Page
{
    return Page::factory()->article($overview)->published()
        ->datedAt(CarbonImmutable::parse('2026-12-09 09:00:00')->subDays($daysAgo))
        ->create();
}

it('lists only the live articles visitors see, newest first', function (): void {
    $older = articleOnSite($this->overview, daysAgo: 5);
    $newer = articleOnSite($this->overview, daysAgo: 1);
    Page::factory()->article($this->overview)->create();
    Page::factory()->article($this->overview)->scheduledAt(now()->addDay())->create();
    Page::factory()->article($this->overview)->datedAt(now()->subMonth())->create();
    Page::factory()->article($this->overview)->published()->hidden()->create();
    Page::factory()->article($this->overview)->published()->deletedAt(now())->create();
    Page::factory()->article($this->overview, 'blog')->published()->create();
    Page::factory()->under($this->overview)->published()->create();

    $list = ListArticles::run(new News, new ArticleFilter);

    expect(listedArticleIds($list))->toBe([$newer->id, $older->id])
        ->and($list->total)->toBe(2)
        ->and([$list->page, $list->perPage])->toBe([1, 12]);
});

it('puts the featured articles first on the overview, each part newest first', function (): void {
    $newest = articleOnSite($this->overview, daysAgo: 1);
    $featuredOld = articleOnSite($this->overview, daysAgo: 30);
    $older = articleOnSite($this->overview, daysAgo: 5);
    $featuredNew = articleOnSite($this->overview, daysAgo: 10);
    Page::query()->whereKey([$featuredOld->id, $featuredNew->id])->update(['featured' => true]);

    $list = ListArticles::run(new News, new ArticleFilter);

    expect(listedArticleIds($list))->toBe([$featuredNew->id, $featuredOld->id, $newest->id, $older->id])
        ->and(array_map(fn (ArticleDescription $article): bool => $article->featured, $list->articles))->toBe([true, true, false, false])
        ->and((new ArticleFilter)->selection)->toBe(ArticleSelection::Overview);
});

it('puts the featured articles that do not fit the first page on the pages that follow', function (): void {
    $newest = articleOnSite($this->overview, daysAgo: 1);
    $featured = array_map(fn (int $daysAgo): Page => articleOnSite($this->overview, $daysAgo), [10, 20, 30]);
    Page::query()->whereKey(array_map(fn (Page $article): int => $article->id, $featured))->update(['featured' => true]);

    $first = ListArticles::run(new News, new ArticleFilter(page: 1, perPage: 2));
    $second = ListArticles::run(new News, new ArticleFilter(page: 2, perPage: 2));

    expect(listedArticleIds($first))->toBe([$featured[0]->id, $featured[1]->id])
        ->and(listedArticleIds($second))->toBe([$featured[2]->id, $newest->id])
        ->and($second->total)->toBe(4);
});

it('lists the newest articles without putting the featured first', function (): void {
    $newest = articleOnSite($this->overview, daysAgo: 1);
    $featured = articleOnSite($this->overview, daysAgo: 10);
    $featured->forceFill(['featured' => true])->save();

    expect(listedArticleIds(ListArticles::run(new News, new ArticleFilter(selection: ArticleSelection::Newest))))
        ->toBe([$newest->id, $featured->id]);
});

it('lists only the featured articles visitors see, newest first, and counts only those', function (): void {
    articleOnSite($this->overview, daysAgo: 1);
    $older = articleOnSite($this->overview, daysAgo: 20);
    $newer = articleOnSite($this->overview, daysAgo: 10);
    Page::factory()->article($this->overview)->featured()->create();
    Page::factory()->article($this->overview)->published()->hidden()->featured()->create();
    Page::query()->whereKey([$older->id, $newer->id])->update(['featured' => true]);

    $list = ListArticles::run(new News, new ArticleFilter(selection: ArticleSelection::Featured));

    expect(listedArticleIds($list))->toBe([$newer->id, $older->id])
        ->and($list->total)->toBe(2);
});

it('puts a featured draft first once it is published', function (): void {
    $newest = articleOnSite($this->overview, daysAgo: 1);
    $draft = Page::factory()->article($this->overview)->featured()->create();

    expect(listedArticleIds(ListArticles::run(new News, new ArticleFilter)))->toBe([$newest->id]);

    PublishPage::run($draft);

    expect(listedArticleIds(ListArticles::run(new News, new ArticleFilter)))->toBe([$draft->id, $newest->id]);
});

it('lists one page of the articles at a time', function (): void {
    $articles = array_map(fn (int $daysAgo): Page => articleOnSite($this->overview, $daysAgo), [1, 2, 3, 4, 5]);

    $second = ListArticles::run(new News, new ArticleFilter(page: 2, perPage: 2));
    $last = ListArticles::run(new News, new ArticleFilter(page: 3, perPage: 2));

    expect(listedArticleIds($second))->toBe([$articles[2]->id, $articles[3]->id])
        ->and([$second->page, $second->perPage, $second->total])->toBe([2, 2, 5])
        ->and(listedArticleIds($last))->toBe([$articles[4]->id]);
});

it('takes twelve articles to a page unless the site asks for another number', function (): void {
    foreach (range(1, 13) as $daysAgo) {
        articleOnSite($this->overview, $daysAgo);
    }

    expect(ListArticles::run(new News, new ArticleFilter)->articles)->toHaveCount(12)
        ->and(ArticleFilter::PER_PAGE)->toBe(12);
});

it('counts a page or a number below one as one', function (): void {
    $newest = articleOnSite($this->overview, 1);
    articleOnSite($this->overview, 2);

    $list = ListArticles::run(new News, new ArticleFilter(page: 0, perPage: -3));

    expect(listedArticleIds($list))->toBe([$newest->id])
        ->and([$list->page, $list->perPage])->toBe([1, 1]);
});

it('lists nothing past the last page and only counts to know it', function (): void {
    articleOnSite($this->overview);
    DB::enableQueryLog();

    $list = ListArticles::run(new News, new ArticleFilter(page: 2));

    expect($list->articles)->toBe([])
        ->and($list->total)->toBe(1)
        ->and(DB::getQueryLog())->toHaveCount(1);
});

it('takes the largest page and the largest number without an error', function (): void {
    $article = articleOnSite($this->overview);

    expect(ListArticles::run(new News, new ArticleFilter(page: PHP_INT_MAX))->articles)->toBe([])
        ->and(listedArticleIds(ListArticles::run(new News, new ArticleFilter(perPage: PHP_INT_MAX))))->toBe([$article->id]);
});

it('lists what visitors see in the edit mode too: no draft, and the published text', function (): void {
    $article = Page::factory()->article($this->overview)->published()->datedAt(now()->subDay())
        ->withStrips([storedStrip('hero', ['intro' => 'De tekst die bezoekers nu op de pagina lezen.'])])
        ->withDraft([storedStrip('hero', ['intro' => 'Een langere nieuwe tekst die nog in het concept van het bericht staat.'])])
        ->create();
    Page::factory()->article($this->overview)->withDraft([storedStrip('hero')])->create();
    app()->instance(EditMode::class, EditMode::on());

    $list = ListArticles::run(new News, new ArticleFilter);

    expect(listedArticleIds($list))->toBe([$article->id])
        ->and([$list->articles[0]->summary, $list->articles[0]->words])->toBe(['De tekst die bezoekers nu op de pagina lezen.', 9]);
});

it('asks the database as often for four articles as for one', function (): void {
    Storage::fake('public');
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ListArticles::run(new News, new ArticleFilter);

        return count(DB::getQueryLog());
    };
    $article = fn (int $daysAgo): Page => Page::factory()->article($this->overview)->published()->at('/nieuws/bericht-'.$daysAgo)
        ->byAuthor(Editor::factory()->create())->withPhoto(Media::factory()->create())
        ->datedAt(now()->subDays($daysAgo))->create();

    $article(1);
    $one = $count();
    $article(2);
    $article(3);
    $article(4);

    expect($count())->toBe($one);
});

it('lists the articles of one category, counts only those and says which it filtered on', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $club = Category::factory()->named('Clubnieuws')->create();
    $first = articleOnSite($this->overview, 1);
    $first->update(['category_id' => $youth->id]);
    articleOnSite($this->overview, 2)->update(['category_id' => $club->id]);
    $third = articleOnSite($this->overview, 3);
    $third->update(['category_id' => $youth->id]);
    articleOnSite($this->overview, 4);

    $list = ListArticles::run(new News, new ArticleFilter(category: 'jeugd'));

    expect(listedArticleIds($list))->toBe([$first->id, $third->id])
        ->and($list->total)->toBe(2)
        ->and($list->category)->toBe('jeugd')
        ->and(ListArticles::run(new News, new ArticleFilter)->category)->toBeNull();
});

it('filters nothing on a category that is not there or sorts another collection', function (): void {
    Category::factory()->named('Jeugd')->inCollection('blog')->create();
    $articles = [articleOnSite($this->overview, 1), articleOnSite($this->overview, 2)];

    foreach (['weg', 'jeugd'] as $slug) {
        $list = ListArticles::run(new News, new ArticleFilter(category: $slug));

        expect(listedArticleIds($list))->toBe([$articles[0]->id, $articles[1]->id])
            ->and($list->category)->toBeNull();
    }
});
