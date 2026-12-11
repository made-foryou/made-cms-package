<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The categories of a collection in the order of the editor (ListCategories), with how the articles that are not
 * deleted spread over them.
 */
final readonly class Categories
{
    /**
     * @param  list<CategorySummary>  $all
     * @param  int  $withoutCategory  the articles that are not deleted and have no category
     * @param  int|null  $mostUsedId  the category with the most articles, the first in the order of the ones with as
     *                                many; null without a category
     */
    public function __construct(
        public array $all,
        public int $withoutCategory,
        public ?int $mostUsedId,
    ) {}

    public function isEmpty(): bool
    {
        return $this->all === [];
    }

    public function find(int $categoryId): ?CategorySummary
    {
        foreach ($this->all as $category) {
            if ($category->id === $categoryId) {
                return $category;
            }
        }

        return null;
    }
}
