<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A category of a collection as a list shows it.
 */
final readonly class CategorySummary
{
    /**
     * @param  string  $slug  its key in an address of the site
     * @param  int  $articles  its articles that are not deleted: live, planned and drafts
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $articles,
    ) {}
}
