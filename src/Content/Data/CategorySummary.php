<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A category of a collection as a list shows it.
 */
final readonly class CategorySummary
{
    /**
     * @param  string  $slug  its key in an address of the site
     * @param  int  $articles  its articles in the list it belongs to: those that are not deleted (live, planned and
     *                         drafts) for the CMS (ListCategories), those visitors see for the site (ListSiteCategories)
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $articles,
    ) {}
}
