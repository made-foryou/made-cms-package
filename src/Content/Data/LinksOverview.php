<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkView;

/**
 * The screen Links (OpenLinksOverview): the destinations or the pages the filter shows, what is open, and the counts of
 * the filters, which always count destinations.
 */
final readonly class LinksOverview
{
    /**
     * @param  LinkFilter  $filter  the filter that is on, also when none was asked
     * @param  array<value-of<LinkFilter>, int>  $counts  the destinations of every filter
     * @param  int  $internalBroken  the destinations on the site itself a visitor misses
     * @param  list<ListedLink>  $links  in the view of the destinations, on the most pages first
     * @param  list<LinkPage>  $pages  in the view of the pages, in the order of the menu
     * @param  LinkPanel|null  $panel  the destination that is open
     * @param  int|null  $openPage  the page that is open
     * @param  list<LinkOnPage>  $onPage  the links on that page, in the order of its strips
     * @param  CarbonImmutable|null  $checkedAt  since when every address that was ever checked is checked: the oldest of
     *                                           their last checks, so checking one address again does not move it
     * @param  CarbonImmutable|null  $checkingSince  when the round that runs now began (StartLinkCheck)
     */
    public function __construct(
        public LinkView $view,
        public LinkFilter $filter,
        public array $counts,
        public int $internalBroken,
        public array $links = [],
        public array $pages = [],
        public ?LinkPanel $panel = null,
        public ?int $openPage = null,
        public array $onPage = [],
        public ?CarbonImmutable $checkedAt = null,
        public ?CarbonImmutable $checkingSince = null,
    ) {}
}
