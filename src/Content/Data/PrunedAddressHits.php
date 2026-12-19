<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What made-cms:prune removed of the traffic on the addresses: the rows of counts, the dead doors it forgot, and the
 * dead doors at addresses bots look for, with their counts.
 */
final readonly class PrunedAddressHits
{
    public function __construct(
        public int $hits,
        public int $paths,
        public int $botPaths,
    ) {}
}
