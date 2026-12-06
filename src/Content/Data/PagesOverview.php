<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;

/**
 * The pages screen (OpenPagesOverview): the whole tree, the part a search and a filter show, the other menus, and how
 * the site stands, counted over every page whatever the search.
 */
final readonly class PagesOverview
{
    /**
     * @param  PageTree  $tree  every page, in menu order
     * @param  PageTree  $shown  the pages that match the search, each with the pages above it; the whole tree without one
     * @param  list<int>  $matches  the ids of the pages that match the search
     * @param  array<string, list<PageNode>>  $filtered  the pages of every filter over the whole site, by filter, in menu order
     * @param  int  $inSiteMenu  how many pages the site shows in at least one of its menus
     * @param  OtherMenus  $menus  the pages of the menus the site names next to the main menu
     * @param  PageTags  $tags  the tags of the pages, and every tag in use
     * @param  PageSearch  $search  the search as it is applied: what the site does not know is left out
     * @param  list<PageNode>  $found  the pages that match the search, in menu order, without the pages above them
     * @param  array<string, list<PageSearchOption>>  $options  per list of the search its options, with the pages of the
     *                                                          whole site that answer to each
     */
    public function __construct(
        public PageTree $tree,
        public PageTree $shown,
        public array $matches,
        public PageSearch $search,
        public PagesAttention $attention,
        public array $filtered,
        public int $inSiteMenu,
        public OtherMenus $menus,
        public PageTags $tags,
        public array $found = [],
        public array $options = [],
    ) {}

    /**
     * The options of a list of the search in their order, each with its number of pages over the whole site.
     *
     * @return list<PageSearchOption>
     */
    public function options(PageFacet $facet): array
    {
        return $this->options[$facet->value] ?? [];
    }

    /**
     * The pages of a filter over the whole site, in menu order.
     *
     * @return list<PageNode>
     */
    public function inFilter(PageFilter $filter): array
    {
        return $this->filtered[$filter->value] ?? [];
    }

    /**
     * How many pages of the whole site a filter shows.
     */
    public function count(PageFilter $filter): int
    {
        return count($this->inFilter($filter));
    }

    /**
     * Whether a page matches the search itself, rather than standing in the list for a page under it.
     */
    public function matches(int $id): bool
    {
        return in_array($id, $this->matches, true);
    }
}
