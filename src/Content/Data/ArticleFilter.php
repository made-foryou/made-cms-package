<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\ArticleSelection;

/**
 * Which articles the site lists (ListArticles): the overview, the newest or the featured ones, which page of them, how
 * many to a page and the slug of the category to filter on. The number is the site's, as it fits its grid, never the
 * visitor's; the category comes from the visitor's address, so one that is not there filters nothing.
 */
final readonly class ArticleFilter
{
    /** The number of articles on one page when the site asks for none. */
    public const int PER_PAGE = 12;

    public function __construct(
        public int $page = 1,
        public int $perPage = self::PER_PAGE,
        public ArticleSelection $selection = ArticleSelection::Overview,
        public ?string $category = null,
    ) {}
}
