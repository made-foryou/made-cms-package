<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Link;

/**
 * Where a destination leads through the redirects of the site: the addresses of the redirects it passes, in order, the
 * destination at the end, and whether it came back to an address it passed or started from.
 */
final readonly class RedirectTrace
{
    /**
     * @param  list<PagePath>  $hops
     */
    public function __construct(
        public array $hops,
        public Link $end,
        public bool $loops,
    ) {}
}
