<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A category an editor put at another place in the list of its collection.
 */
final readonly class MovedCategory
{
    /**
     * @param  int  $position  its place now, 0 for the first
     * @param  int  $count  the categories in the list
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $position,
        public int $count,
    ) {}
}
