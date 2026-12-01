<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What a round of the check found (CheckLinks): the addresses it asked and how they stand now.
 */
final readonly class CheckedLinks
{
    /**
     * @param  int  $failing  addresses that failed now without being broken yet: once more and they are
     */
    public function __construct(
        public int $addresses,
        public int $works,
        public int $broken,
        public int $cannotCheck,
        public int $failing,
    ) {}
}
