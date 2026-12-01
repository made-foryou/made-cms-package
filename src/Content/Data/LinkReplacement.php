<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Link;

/**
 * A destination whose places go to another destination.
 */
final readonly class LinkReplacement
{
    public function __construct(
        public Link $from,
        public Link $to,
    ) {}
}
