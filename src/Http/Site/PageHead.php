<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use JsonSerializable;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\DescribeArticleHead;
use Made\CmsPackage\Content\Actions\DescribePageMeta;
use Made\CmsPackage\Content\Data\PageMeta;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;

/**
 * What the head of a page tells Google and an app that shows a shared link to it: the meta of DescribePageMeta, and
 * for an article also that it is one, when it appeared and was last published, its category, the author a visitor
 * sees and the structured data Google reads (schema.org Article). <x-made-cms::meta> prints it; an Inertia page gets
 * toArray() (or the json of it) and prints it in its own head. The moments are in the timezone of the app; an article
 * that never appeared has none, and a hidden author is left out, so the site stands as the publisher alone.
 *
 * @phpstan-import-type SharedImage from \Made\CmsPackage\Content\Data\ShareImage
 *
 * @phpstan-type ArticleTags array{published_time: string|null, modified_time: string|null, section: string|null, author: string|null}
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class PageHead implements Arrayable, JsonSerializable
{
    /**
     * The most characters of a headline Google reads.
     */
    private const int HEADLINE = 110;

    /**
     * @param  string  $name  the name of the page without the asterisks of its emphasis
     * @param  bool  $article  whether the page is an article
     * @param  CarbonImmutable|null  $published  the moment an article first appeared
     * @param  CarbonImmutable|null  $modified  the moment an article was last published, only after it appeared
     * @param  string|null  $section  the name of the category of an article
     * @param  string|null  $author  the name of the author a visitor sees
     */
    public function __construct(
        public PageMeta $meta,
        public string $name,
        public bool $article,
        public ?CarbonImmutable $published,
        public ?CarbonImmutable $modified,
        public ?string $section,
        public ?string $author,
    ) {}

    public static function of(Page $page): self
    {
        $meta = DescribePageMeta::run($page);
        $name = Emphasis::plain($page->title);
        $head = DescribeArticleHead::run($page);

        if ($head === null) {
            return new self($meta, $name, article: false, published: null, modified: null, section: null, author: null);
        }

        $published = $head->datedAt;
        $modified = $published === null ? null : $head->publishedAt;
        $authorId = $head->authorId;

        return new self(
            meta: $meta,
            name: $name,
            article: true,
            published: $published === null ? null : Day::local($published),
            modified: $modified === null ? null : Day::local($modified),
            section: $head->category?->name,
            author: $authorId === null ? null : NameEditors::run([$authorId])[$authorId] ?? null,
        );
    }

    /**
     * The og:type: an article, or a website for any other page.
     */
    public function type(): string
    {
        return $this->article ? 'article' : 'website';
    }

    /**
     * The robots meta: noindex for a page Google may not show; an article Google may show lets it show its photo
     * large; null for no tag.
     */
    public function robots(): ?string
    {
        if (! $this->meta->indexable) {
            return 'noindex';
        }

        return $this->article ? 'max-image-preview:large' : null;
    }

    /**
     * The structured data of an article (schema.org Article); null for any other page.
     *
     * @return array<string, mixed>|null
     */
    public function structuredData(): ?array
    {
        if (! $this->article) {
            return null;
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => mb_strlen($this->name) <= self::HEADLINE ? $this->name : Str::limit($this->name, self::HEADLINE - 1, '…'),
            'image' => $this->meta->image === null ? null : [$this->meta->image->url],
            'datePublished' => $this->published?->toIso8601String(),
            'dateModified' => $this->modified?->toIso8601String(),
            'author' => $this->author === null ? null : [['@type' => 'Person', 'name' => $this->author]],
            'publisher' => $this->meta->siteName === null ? null : ['@type' => 'Organization', 'name' => $this->meta->siteName],
            'mainEntityOfPage' => $this->meta->canonical,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array{title: string, description: string|null, canonical: string|null, indexable: bool, image: SharedImage|null, site_name: string|null, type: string, robots: string|null, article: ArticleTags|null, structured_data: array<string, mixed>|null}
     */
    public function toArray(): array
    {
        return [
            ...$this->meta->toArray(),
            'type' => $this->type(),
            'robots' => $this->robots(),
            'article' => ! $this->article ? null : [
                'published_time' => $this->published?->toIso8601String(),
                'modified_time' => $this->modified?->toIso8601String(),
                'section' => $this->section,
                'author' => $this->author,
            ],
            'structured_data' => $this->structuredData(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
