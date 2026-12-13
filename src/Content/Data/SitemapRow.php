<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\SitemapStanding;

/**
 * A page on the screen of the sitemap: its name, address and depth in the menu, when it was last published (its
 * lastmod) and whether it is in the sitemap.
 */
final readonly class SitemapRow
{
    /**
     * @param  string  $name  the stored title: an article may hold emphasis, which whoever shows it takes away
     * @param  string|null  $collection  the key of the collection of an article, null for a page of the tree
     * @param  bool  $takenOff  an article taken off the site (ArticleState::takenOff()), whose standing is a draft
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?PagePath $path,
        public int $depth,
        public ?CarbonImmutable $publishedAt,
        public SitemapStanding $standing,
        public ?string $collection = null,
        public bool $takenOff = false,
    ) {}
}
