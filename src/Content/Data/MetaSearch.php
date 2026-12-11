<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\MetaFilter;
use Made\CmsPackage\Content\Enums\PageKind;

/**
 * What the Meta-overzicht is asked to show: a filter, the page to open and how many points this round put in order.
 */
final readonly class MetaSearch
{
    /**
     * More points than any site holds: an address or a form that says more is not a round.
     */
    public const int MAX_DONE = 10000;

    /**
     * @param  MetaFilter|null  $filter  null leaves the choice to the screen
     * @param  int|null  $pageId  the page to open; null opens the first point
     * @param  int  $done  the points this round put in order, for "3 van 10"
     * @param  PageKind|null  $kind  only the pages of the tree or only the articles; null for both
     */
    public function __construct(
        public ?MetaFilter $filter = null,
        public ?int $pageId = null,
        public int $done = 0,
        public ?PageKind $kind = null,
    ) {}
}
