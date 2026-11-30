<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Page;

/**
 * A page after its basics changed, with the addresses it and the pages under it left that send their visitors on now.
 */
final readonly class UpdatedPage
{
    /**
     * @param  list<ForwardedAddress>  $forwarded  each parent before the pages under it; empty when no published page moved
     */
    public function __construct(
        public Page $page,
        public array $forwarded = [],
    ) {}
}
