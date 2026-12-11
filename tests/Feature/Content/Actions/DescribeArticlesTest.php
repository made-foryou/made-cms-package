<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Content\Actions\DescribeArticles;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
    $this->overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws']);
});

it('describes the articles in the order they are given', function (): void {
    $first = Page::factory()->article($this->overview)->published()->create(['title' => 'Eerste']);
    $second = Page::factory()->article($this->overview)->published()->create(['title' => 'Tweede']);

    $titles = array_map(fn (ArticleDescription $article): string => $article->title, DescribeArticles::run([$second, $first]));

    expect($titles)->toBe(['Tweede', 'Eerste']);
});

it('gives each article its id, its address and the page it hangs under', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->create();

    $described = DescribeArticles::run([$article])[0];

    expect($described->id)->toBe($article->id)
        ->and($described->path?->value)->toBe('/nieuws/open-dag')
        ->and($described->overview?->id)->toBe($this->overview->id)
        ->and($described->overview?->title)->toBe($this->overview->title)
        ->and($described->overview?->path?->value)->toBe('/nieuws')
        ->and($described->overview?->status)->toBe(PageStatus::Published);
});

it('reads the addresses and the pages above them at once', function (): void {
    $articles = Page::factory()->count(3)->article($this->overview)->published()
        ->sequence(fn ($sequence): array => ['slug' => 'bericht-'.$sequence->index])
        ->create()->all();
    $articles = Page::query()->whereKey(array_map(fn (Page $page): int => $page->id, $articles))->orderBy('id')->get()->all();
    DB::enableQueryLog();

    $described = DescribeArticles::run($articles);

    expect(array_map(fn (ArticleDescription $article): ?string => $article->overview?->path?->value, $described))->toBe(['/nieuws', '/nieuws', '/nieuws'])
        ->and(DB::getQueryLog())->toHaveCount(3);
});

it('finds the photos of every article at once', function (): void {
    Storage::fake('public');
    $articles = Page::factory()->count(3)->article($this->overview)->published()
        ->sequence(fn (): array => ['photo_id' => Media::factory()->create()->id])
        ->create()->all();

    $sql = [];
    DB::listen(function ($query) use (&$sql): void {
        $sql[] = $query->sql;
    });

    $described = DescribeArticles::run($articles);

    expect(array_filter($described, fn (ArticleDescription $article): bool => $article->photo !== null))->toHaveCount(3)
        ->and(array_filter($sql, fn (string $query): bool => str_contains($query, quoted('cms_media'))))->toHaveCount(1);
});

it('reads the published strips in the edit mode too, unless asked to follow it', function (): void {
    $article = Page::factory()->article($this->overview)->published()
        ->withStrips([storedStrip('hero', ['intro' => 'De tekst die bezoekers nu op de pagina lezen.'])])
        ->withDraft([storedStrip('hero', ['intro' => 'Een langere nieuwe tekst die nog in het concept van het bericht staat.'])])
        ->create();
    app()->instance(EditMode::class, EditMode::on());

    $listed = DescribeArticles::run([$article])[0];
    $followed = DescribeArticles::run([$article], followEditMode: true)[0];

    expect([$listed->summary, $listed->words])->toBe(['De tekst die bezoekers nu op de pagina lezen.', 9])
        ->and([$followed->summary, $followed->words])->toBe(['Een langere nieuwe tekst die nog in het concept van het bericht staat.', 13]);
});

it('refuses a page of the tree before it asks the database anything', function (): void {
    $article = Page::factory()->article($this->overview)->published()->create();
    $page = Page::factory()->create();
    DB::enableQueryLog();

    expect(fn () => DescribeArticles::run([$article, $page]))->toThrow(NotAnArticle::class)
        ->and(DB::getQueryLog())->toBe([]);
});

it('describes no articles without asking the database', function (): void {
    DB::enableQueryLog();

    expect(DescribeArticles::run([]))->toBe([])
        ->and(DB::getQueryLog())->toBe([]);
});

it('gives each article its category, read at once', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $club = Category::factory()->named('Clubnieuws')->create();
    $articles = Page::factory()->count(3)->article($this->overview)->published()
        ->sequence(['category_id' => $youth->id], ['category_id' => $club->id], ['category_id' => null])
        ->create()->all();
    $articles = Page::query()->whereKey(array_map(fn (Page $page): int => $page->id, $articles))->orderBy('id')->get()->all();
    DB::enableQueryLog();

    $described = DescribeArticles::run($articles);

    $categories = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], quoted('cms_categories')));

    expect(array_map(fn (ArticleDescription $article): ?string => $article->category?->name, $described))->toBe(['Jeugd', 'Clubnieuws', null])
        ->and($described[0]->category?->slug)->toBe('jeugd')
        ->and($described[0]->category?->id)->toBe($youth->id)
        ->and($categories)->toHaveCount(1);
});
