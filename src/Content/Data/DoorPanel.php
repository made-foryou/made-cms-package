<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The dead door open beside the list (design 9.5): where its visitors came from, the proposed destination with other
 * pages to choose, and the pages whose links follow when it is sent to a page.
 */
final readonly class DoorPanel
{
    /**
     * @param  list<DoorReferrer>  $referrers  the most first
     */
    public function __construct(
        public NotFoundDoor $door,
        public RedirectSuggestions $suggestions,
        public array $referrers,
        public PageReferences $references,
    ) {}
}
