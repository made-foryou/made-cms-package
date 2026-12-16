<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkView;

/**
 * What the screen Links is asked from its address. Never refused: what it does not find gives way.
 */
final readonly class LinkSearch
{
    /**
     * @param  LinkFilter|null  $filter  null to let the screen choose
     * @param  int|null  $linkId  the destination to open (cms_links), in the view of the destinations
     * @param  int|null  $pageId  the page to open, in the view of the pages
     */
    public function __construct(
        public LinkView $view = LinkView::Destinations,
        public ?LinkFilter $filter = null,
        public ?int $linkId = null,
        public ?int $pageId = null,
    ) {}
}
