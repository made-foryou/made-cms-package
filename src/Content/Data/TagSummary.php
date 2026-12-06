<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A tag as a list shows it, with the count of its pages that are not deleted.
 */
final readonly class TagSummary
{
    public function __construct(
        public int $id,
        public string $name,
        public int $pages,
    ) {}
}
