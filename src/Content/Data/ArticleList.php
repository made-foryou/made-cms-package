<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * One page of the articles visitors see, and what the site needs to lead to the other pages.
 */
final readonly class ArticleList
{
    /**
     * @param  list<ArticleDescription>  $articles  in the order of the list; none past the last page
     * @param  int  $page  the page, one or more
     * @param  int  $perPage  the number of articles on a page, one or more
     * @param  int  $total  the articles visitors see, on every page together
     * @param  string|null  $category  the slug of the category the list filtered on, for the links to the other
     *                                 pages; null for none, also when the filter named a category that is not there
     */
    public function __construct(
        public array $articles,
        public int $page,
        public int $perPage,
        public int $total,
        public ?string $category = null,
    ) {}
}
