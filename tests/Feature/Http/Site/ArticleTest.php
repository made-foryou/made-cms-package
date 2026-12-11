<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\Article;

beforeEach(function (): void {
    useStripTypes();
    $this->overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws', 'title' => 'Nieuws']);
});

it('gives the site an article with the name of its author, its address and the page it hangs under', function (): void {
    config(['app.timezone' => 'Europe/Amsterdam']);
    $author = Editor::factory()->create(['name' => 'Sanne de Vries']);
    $article = Page::factory()->article($this->overview)->published()->byAuthor($author)->at('/nieuws/open-dag')
        ->datedAt(CarbonImmutable::parse('2026-12-08 09:30:00', 'UTC'))
        ->withStrips([storedStrip('hero', ['intro' => 'De open dag was een groot succes.'])])
        ->create(['title' => 'De *open* dag', 'summary' => 'Honderd bezoekers speelden mee.']);

    $shown = Article::of($article);

    expect($shown->title)->toBe('De *open* dag')
        ->and($shown->author)->toBe('Sanne de Vries')
        ->and($shown->date?->getTimezone()->getName())->toBe('Europe/Amsterdam')
        ->and($shown->toArray())->toBe([
            'id' => $article->id,
            'title' => 'De *open* dag',
            'href' => '/nieuws/open-dag',
            'date' => '2026-12-08T10:30:00+01:00',
            'author' => 'Sanne de Vries',
            'photo' => null,
            'summary' => 'Honderd bezoekers speelden mee.',
            'words' => 7,
            'featured' => false,
            'category' => null,
            'overview' => ['id' => $this->overview->id, 'title' => 'Nieuws', 'href' => '/nieuws'],
        ]);
});

it('gives the category of an article with the address of its overview page filtered on it', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $article = Page::factory()->article($this->overview)->published()->create(['category_id' => $youth->id]);
    $closed = Page::factory()->article(Page::factory()->at('/blog')->create())->create(['category_id' => $youth->id]);

    expect(Article::of($article)->toArray()['category'])->toBe(['key' => 'jeugd', 'name' => 'Jeugd', 'href' => '/nieuws?categorie=jeugd'])
        ->and(Article::of($closed)->toArray()['category'])->toBe(['key' => 'jeugd', 'name' => 'Jeugd', 'href' => null]);
});

it('gives no name for an author visitors do not see or who left', function (): void {
    $hidden = Page::factory()->article($this->overview)->byAuthor(Editor::factory()->create(['name' => 'Sanne de Vries']), shown: false)->create();
    $leaving = Editor::factory()->create();
    $left = Page::factory()->article($this->overview)->byAuthor($leaving)->create();
    $leaving->delete();

    expect(Article::of($hidden)->author)->toBeNull()
        ->and(Article::of($left)->author)->toBeNull()
        ->and(Article::of($left)->toArray()['date'])->toBeNull();
});

it('gives no link to an overview page visitors cannot open', function (): void {
    $overview = Page::factory()->at('/blog')->create(['title' => 'Blog']);
    $article = Page::factory()->article($overview)->at('/blog/open-dag')->create();

    expect(Article::of($article)->overview)->toBe(['id' => $overview->id, 'title' => 'Blog', 'href' => null]);
});

it('turns into the same json as its array, for an Inertia page or a strip', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')
        ->datedAt(CarbonImmutable::parse('2026-12-08 09:30:00'))->create();

    $shown = Article::of($article);

    expect(json_decode((string) json_encode($shown), true))->toBe($shown->toArray());
});

it('gives the site a page of the live articles, newest first, with links to the other pages', function (): void {
    useCollections();
    $overview = newsOverview('/actueel');
    $articles = array_map(fn (int $daysAgo): Page => Page::factory()->article($overview)->published()
        ->at('/actueel/bericht-'.$daysAgo)->datedAt(now()->subDays($daysAgo))->create(), [1, 2, 3, 4, 5]);
    servePages(fn (Page $page) => response()->json(Article::paginate(2)));

    $response = $this->get('/actueel?page=2&made-cms=preview')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$articles[2]->id, $articles[3]->id])
        ->and($response->json('data.0.href'))->toBe('/actueel/bericht-3')
        ->and($response->json('total'))->toBe(5)
        ->and($response->json('current_page'))->toBe(2)
        ->and($response->json('last_page'))->toBe(3)
        ->and($response->json('prev_page_url'))->toBe('/actueel?page=1')
        ->and($response->json('next_page_url'))->toBe('/actueel?page=3');
});

it('reads the page from the name the site gives it, or takes the page the site gives', function (): void {
    useCollections();
    $overview = $this->overview;
    $articles = array_map(fn (int $daysAgo): Page => Page::factory()->article($overview)->published()
        ->datedAt(now()->subDays($daysAgo))->create(), [1, 2, 3]);
    servePages(fn (Page $page) => response()->json(Article::paginate(1, 'pagina')));

    $response = $this->get('/nieuws?pagina=3&page=2')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$articles[2]->id])
        ->and($response->json('prev_page_url'))->toBe('/nieuws?pagina=2')
        ->and(Article::paginate(1, page: 2)->items()[0]->id)->toBe($articles[1]->id);
});

it('takes twelve articles to a page unless the site asks for another number', function (): void {
    useCollections();
    $overview = $this->overview;
    Page::factory()->count(13)->article($overview)->published()->create();

    expect(Article::paginate()->perPage())->toBe(12)
        ->and(Article::paginate()->count())->toBe(12)
        ->and(Article::paginate()->lastPage())->toBe(2);
});

it('gives the newest articles, for a strip on another page', function (): void {
    useCollections();
    $overview = $this->overview;
    $articles = array_map(fn (int $daysAgo): Page => Page::factory()->article($overview)->published()
        ->datedAt(now()->subDays($daysAgo))->create(), [4, 1, 3, 2]);

    expect(array_map(fn (Article $article): int => $article->id, Article::newest(3)))->toBe([$articles[1]->id, $articles[3]->id, $articles[2]->id]);
});

it('gives the newest articles also when others are featured', function (): void {
    useCollections();
    $overview = $this->overview;
    $featured = Page::factory()->article($overview)->published()->featured()->datedAt(now()->subDays(10))->create();
    $newest = Page::factory()->article($overview)->published()->datedAt(now()->subDay())->create();

    expect(array_map(fn (Article $article): int => $article->id, Article::newest(2)))->toBe([$newest->id, $featured->id])
        ->and(Article::newest(2)[1]->featured)->toBeTrue();
});

it('puts the featured articles first on a page of the overview', function (): void {
    useCollections();
    $overview = $this->overview;
    $newest = Page::factory()->article($overview)->published()->datedAt(now()->subDay())->create();
    $featured = Page::factory()->article($overview)->published()->featured()->datedAt(now()->subDays(10))->create();

    expect(array_map(fn (Article $article): int => $article->id, Article::paginate()->items()))->toBe([$featured->id, $newest->id]);
});

it('gives the featured articles, newest first: all of them, or as many as the site asks for', function (): void {
    useCollections();
    $overview = $this->overview;
    $articles = array_map(fn (int $daysAgo): Page => Page::factory()->article($overview)->published()->featured()
        ->datedAt(now()->subDays($daysAgo))->create(), [20, 5, 13]);
    Page::factory()->article($overview)->published()->datedAt(now()->subDay())->create();
    Page::factory()->article($overview)->featured()->create();

    expect(array_map(fn (Article $article): int => $article->id, Article::featured()))->toBe([$articles[1]->id, $articles[2]->id, $articles[0]->id])
        ->and(array_map(fn (Article $article): int => $article->id, Article::featured(2)))->toBe([$articles[1]->id, $articles[2]->id])
        ->and(Article::featured(2)[0]->toArray()['featured'])->toBeTrue();
});

describe('filtered on a category', function (): void {
    beforeEach(function (): void {
        useCollections();
        $this->youth = Category::factory()->named('Jeugd')->create();
        $this->articles = array_map(fn (int $daysAgo): Page => Page::factory()->article($this->overview)->published()
            ->datedAt(now()->subDays($daysAgo))->create(['category_id' => $daysAgo % 2 === 1 ? $this->youth->id : null]), [1, 2, 3, 4, 5]);
    });

    it('gives a page of the articles of the category in the address, which its links keep and nothing else', function (): void {
        servePages(fn (Page $page) => response()->json(Article::paginate(1)));

        $response = $this->get('/nieuws?categorie=jeugd&page=2&made-cms=preview&utm_source=nieuwsbrief')->assertOk();

        expect(array_column($response->json('data'), 'id'))->toBe([$this->articles[2]->id])
            ->and($response->json('total'))->toBe(3)
            ->and($response->json('prev_page_url'))->toBe('/nieuws?categorie=jeugd&page=1')
            ->and($response->json('next_page_url'))->toBe('/nieuws?categorie=jeugd&page=3');
    });

    it('filters nothing on a category that is not there, or on a value that is no text', function (string $query): void {
        servePages(fn (Page $page) => response()->json(Article::paginate(1)));

        $response = $this->get('/nieuws?'.$query.'&page=2')->assertOk();

        expect($response->json('total'))->toBe(5)
            ->and($response->json('next_page_url'))->toBe('/nieuws?page=3');
    })->with([
        'gone' => 'categorie=weg',
        'a list' => 'categorie[]=jeugd',
        'empty' => 'categorie=',
    ]);

    it('never filters the newest or the featured articles', function (): void {
        $this->articles[1]->forceFill(['featured' => true])->save();
        servePages(fn (Page $page) => response()->json([
            'newest' => array_column(array_map(fn (Article $article): array => $article->toArray(), Article::newest(5)), 'id'),
            'featured' => array_column(array_map(fn (Article $article): array => $article->toArray(), Article::featured()), 'id'),
        ]));

        $response = $this->get('/nieuws?categorie=jeugd')->assertOk();

        expect($response->json('newest'))->toBe(array_map(fn (Page $page): int => $page->id, $this->articles))
            ->and($response->json('featured'))->toBe([$this->articles[1]->id]);
    });
});

it('names every author of a page of articles at once', function (): void {
    useCollections();
    $overview = $this->overview;
    $authors = Editor::factory()->count(3)->create();
    foreach ($authors as $author) {
        Page::factory()->article($overview)->published()->byAuthor($author)->create();
    }
    DB::enableQueryLog();

    $names = array_map(fn (Article $article): ?string => $article->author, Article::paginate()->items());
    $editors = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], quoted('cms_editors')));

    expect($names)->toEqualCanonicalizing($authors->pluck('name')->all())
        ->and($editors)->toHaveCount(1);
});

it('tells the developer when the site has no collection', function (): void {
    Article::paginate();
})->throws(UnknownCollection::class);
