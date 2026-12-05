<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A tag that is taken away, with the count of pages that had it (deleted pages not counted).
 */
final readonly class DeletedTag
{
    public function __construct(
        public string $name,
        public int $pages,
    ) {}
}
