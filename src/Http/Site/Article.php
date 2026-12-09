<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\DescribeArticle;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\OverviewPage;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\Day;

/**
 * An article as the site shows it, next to its strips (DescribeArticles), with the name of its author: a view prints
 * it, an Inertia page gets toArray() (or the json of it). The date is the moment the article first appeared, in the
 * timezone of the app. The overview is the page it hangs under, for the breadcrumb and the item of the menu; a visitor
 * may follow it only while it is published, so its href is null before.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 *
 * @phpstan-type ArticleOverview array{id: int, title: string, href: string|null}
 * @phpstan-type ArticleArray array{id: int, title: string, href: string|null, date: string|null, author: string|null, photo: RenderedImage|null, summary: string|null, words: int, overview: ArticleOverview|null}
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class Article implements Arrayable, JsonSerializable
{
    /**
     * @param  string|null  $href  the address of the article; null for a deleted one
     * @param  RenderedImage|null  $photo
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
