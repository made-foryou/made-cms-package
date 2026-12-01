<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Page;

/**
 * A page back from the bin, with the page the redirect left when it was removed sent its visitors to: the links that
 * went there then stay there.
 */
final readonly class RestoredPage
{
    public function __construct(
        public Page $page,
        public ?Page $formerDestination = null,
    ) {}
}
