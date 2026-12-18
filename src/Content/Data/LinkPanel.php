<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The destination the screen Links opens beside its list: every place that links there and the redirects that send their
 * visitors there.
 */
final readonly class LinkPanel
{
    /**
     * @param  list<LinkedPlace>  $places
     * @param  list<IncomingRedirect>  $redirects  the most used first
     * @param  list<PageNode>  $destinations  the published pages with an address its places can go to instead, in the
     *                                        order of the tree; none while it stands on no page
     */
    public function __construct(
        public ListedLink $link,
        public array $places,
        public array $redirects,
        public array $destinations = [],
    ) {}
}
