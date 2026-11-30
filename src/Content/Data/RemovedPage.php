<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Page;

/**
 * A page in the bin, with where its visitors go now.
 */
final readonly class RemovedPage
{
    /**
     * @param  PagePath|null  $path  the address it freed; null for a page without one
     * @param  Page|null  $destination  the page its visitors and the links to it went to; null for none
     * @param  bool  $forwarded  whether its address sends its visitors on to the destination now
     * @param  ReplacedLinkDestination  $moved  what went along to the destination
     */
    public function __construct(
        public Page $page,
        public ?PagePath $path,
        public ?Page $destination,
        public bool $forwarded,
        public ReplacedLinkDestination $moved,
    ) {}
}
