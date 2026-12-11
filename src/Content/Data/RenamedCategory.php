<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Category;

/**
 * A category after an editor gave it another name: itself under that name, or the category of that name it went into.
 */
final readonly class RenamedCategory
{
    /**
     * @param  string  $from  the name the category had
     * @param  bool  $merged  whether it went into another category that had the name already
     * @param  int  $articles  the articles that are not deleted and went along into the other category; 0 without merging
     */
    public function __construct(
        public string $from,
        public Category $category,
        public bool $merged,
        public int $articles,
    ) {}
}
