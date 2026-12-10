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
     */
    public function __construct(
        public array $articles,
        public int $page,
        public int $perPage,
        public int $total,
    ) {}
}
