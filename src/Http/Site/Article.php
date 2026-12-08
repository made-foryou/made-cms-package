<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\DescribeArticle;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\Day;

/**
 * An article as the site shows it, next to its strips (DescribeArticle), with the name of its author: a view prints
 * it, an Inertia page gets toArray(). The date is the moment the article first appeared, in the timezone of the app.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 */
final readonly class Article
{
    /**
     * @param  RenderedImage|null  $photo
     */
    public function __construct(
        public string $title,
        public ?CarbonImmutable $date,
        public ?string $author,
        public ?array $photo,
        public ?string $summary,
        public int $words,
    ) {}

    /**
     * @throws NotAnArticle when the page is a page of the tree
     * @throws MediaDiskNotUsable when the article has a photo and the media disk gives no url a visitor can open
     */
    public static function of(Page $page): self
    {
        $article = DescribeArticle::run($page);
        $names = $article->authorId === null ? [] : NameEditors::run([$article->authorId]);

        return new self(
            title: $article->title,
            date: $article->datedAt === null ? null : Day::local($article->datedAt),
            author: $article->authorId === null ? null : $names[$article->authorId] ?? null,
            photo: $article->photo,
            summary: $article->summary,
            words: $article->words,
        );
    }

    /**
     * @return array{title: string, date: string|null, author: string|null, photo: RenderedImage|null, summary: string|null, words: int}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'date' => $this->date?->toIso8601String(),
            'author' => $this->author,
            'photo' => $this->photo,
            'summary' => $this->summary,
            'words' => $this->words,
        ];
    }
}
