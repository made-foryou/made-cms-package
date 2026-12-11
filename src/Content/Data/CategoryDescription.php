<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The category of an article as the site shows it: its name, and its slug for an address that filters on it.
 */
final readonly class CategoryDescription
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
    ) {}
}
