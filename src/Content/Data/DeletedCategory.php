<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Category;

/**
 * A category an editor took away, and where its articles went.
 */
final readonly class DeletedCategory
{
    /**
     * @param  string  $name  the name it had
     * @param  int  $articles  its articles that are not deleted, which went to the destination
     * @param  Category|null  $destination  the category they went to; null when they have none now
     */
    public function __construct(
        public string $name,
        public int $articles,
        public ?Category $destination,
    ) {}
}
