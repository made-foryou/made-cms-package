<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use JsonSerializable;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\DescribeArticle;
use Made\CmsPackage\Content\Actions\ListArticles;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Data\ArticleFilter;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\OverviewPage;
use Made\CmsPackage\Content\Enums\ArticleSelection;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\Day;

/**
 * An article as the site shows it, next to its strips (DescribeArticles), with the name of its author: a view prints
 * it, an Inertia page gets toArray() (or the json of it). The date is the moment the article first appeared, in the
 * timezone of the app. Featured is whether it stands at the top of the overview, so a site may draw it apart. The
 * category has its key, its name and the address of the overview page filtered on it. The overview is the page it
 * hangs under, for the breadcrumb and the item of the menu; a visitor may follow it, and its category, only while it
 * is published, so their href is null before.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 * @phpstan-import-type CategoryLink from CategoryAddress
 *
 * @phpstan-type ArticleOverview array{id: int, title: string, href: string|null}
 * @phpstan-type ArticleArray array{id: int, title: string, href: string|null, date: string|null, author: string|null, photo: RenderedImage|null, summary: string|null, words: int, featured: bool, category: CategoryLink|null, overview: ArticleOverview|null}
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class Article implements Arrayable, JsonSerializable
{
    /**
     * @param  string|null  $href  the address of the article; null for a deleted one
     * @param  RenderedImage|null  $photo
     * @param  CategoryLink|null  $category
     * @param  ArticleOverview|null  $overview
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?string $href,
        public ?CarbonImmutable $date,
        public ?string $author,
        public ?array $photo,
        public ?string $summary,
        public int $words,
        public bool $featured,
        public ?array $category,
        public ?array $overview,
    ) {}

    /**
     * The article the request serves; in the edit mode with the text an editor is building.
     *
     * @throws NotAnArticle when the page is a page of the tree
     * @throws MediaDiskNotUsable when the article has a photo and the media disk gives no url a visitor can open
     */
    public static function of(Page $page): self
    {
        return self::named([DescribeArticle::run($page)])[0];
    }

    /**
     * One page of the articles visitors see, the featured first and then the newest (ListArticles), as Laravel's
     * paginator: links() for a view, the json of it for an Inertia page. The page comes from the address (?page=2, or
     * the name the site gives) unless the site gives one; the category from ?categorie=, where one that is not there
     * filters nothing. The links lead to the address of the request with only the category it filtered on, so never to
     * the edit mode; withQueryString() takes a filter of the site along. A page past the last is empty: the site
     * answers it.
     *
     * @return LengthAwarePaginator<int, self>
     *
     * @throws UnknownCollection when the site defines no collection
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public static function paginate(int $perPage = ArticleFilter::PER_PAGE, string $pageName = 'page', ?int $page = null): LengthAwarePaginator
    {
        $list = ListArticles::run(
            app(Collections::class)->firstOrFail(),
            new ArticleFilter(
                page: $page ?? Paginator::resolveCurrentPage($pageName),
                perPage: $perPage,
                selection: ArticleSelection::Overview,
                category: CategoryAddress::requested(),
            ),
        );

        $paginator = new LengthAwarePaginator(self::named($list->articles), $list->total, $list->perPage, $list->page, [
            'path' => '/'.ltrim(request()->path(), '/'),
            'pageName' => $pageName,
        ]);

        return $list->category === null ? $paginator : $paginator->appends(CategoryAddress::PARAMETER, $list->category);
    }

    /**
     * The newest articles visitors see, as many as the site asks for: for a strip on another page, such as the home.
     * Always the newest: a featured article stands first only on the overview, and the category of the address never
     * filters them.
     *
     * @return list<self>
     *
     * @throws UnknownCollection when the site defines no collection
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public static function newest(int $count): array
    {
        return self::named(ListArticles::run(app(Collections::class)->firstOrFail(), new ArticleFilter(perPage: $count, selection: ArticleSelection::Newest))->articles);
    }

    /**
     * The featured articles visitors see, newest first: for a strip of their own on another page, such as the home. All
     * of them without a number; an editor may feature as many as they like.
     *
     * @return list<self>
     *
     * @throws UnknownCollection when the site defines no collection
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public static function featured(?int $count = null): array
    {
        return self::named(ListArticles::run(
            app(Collections::class)->firstOrFail(),
            new ArticleFilter(perPage: $count ?? PHP_INT_MAX, selection: ArticleSelection::Featured),
        )->articles);
    }

    /**
     * @return ArticleArray
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'href' => $this->href,
            'date' => $this->date?->toIso8601String(),
            'author' => $this->author,
            'photo' => $this->photo,
            'summary' => $this->summary,
            'words' => $this->words,
            'featured' => $this->featured,
            'category' => $this->category,
            'overview' => $this->overview,
        ];
    }

    /**
     * @return ArticleArray
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * The articles with the names of their authors, asked for at once.
     *
     * @param  list<ArticleDescription>  $articles
     * @return list<self>
     */
    private static function named(array $articles): array
    {
        $authorIds = array_values(array_unique(array_filter(array_map(fn (ArticleDescription $article): ?int => $article->authorId, $articles))));
        $names = $authorIds === [] ? [] : NameEditors::run($authorIds);

        return array_map(fn (ArticleDescription $article): self => new self(
            id: $article->id,
            title: $article->title,
            href: $article->path?->value,
            date: $article->datedAt === null ? null : Day::local($article->datedAt),
            author: $article->authorId === null ? null : $names[$article->authorId] ?? null,
            photo: $article->photo,
            summary: $article->summary,
            words: $article->words,
            featured: $article->featured,
            category: CategoryAddress::link($article->category, self::overview($article->overview)['href'] ?? null),
            overview: self::overview($article->overview),
        ), $articles);
    }

    /**
     * @return ArticleOverview|null
     */
    private static function overview(?OverviewPage $page): ?array
    {
        return $page === null ? null : [
            'id' => $page->id,
            'title' => $page->title,
            'href' => $page->status === PageStatus::Published ? $page->path?->value : null,
        ];
    }
}
