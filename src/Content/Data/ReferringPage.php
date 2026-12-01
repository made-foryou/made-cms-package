<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A page whose strips link to another page.
 */
final readonly class ReferringPage
{
    public function __construct(
        public int $id,
        public string $title,
    ) {}
}
