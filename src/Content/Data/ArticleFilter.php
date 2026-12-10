<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * Which articles the site lists (ListArticles): which page of them, and how many to a page. The number is the site's,
 * as it fits its grid, never the visitor's.
 */
final readonly class ArticleFilter
{
    /** The number of articles on one page when the site asks for none. */
    public const int PER_PAGE = 12;

    public function __construct(
        public int $page = 1,
        public int $perPage = self::PER_PAGE,
    ) {}
}
