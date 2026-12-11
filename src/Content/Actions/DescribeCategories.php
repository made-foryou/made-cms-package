<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\CategoryDescription;
use Made\CmsPackage\Content\Models\Category;

final class DescribeCategories
{
    use AsAction;

    /**
     * The categories of a list of articles as the site shows them, read at once and by their id; nothing is asked
     * without an id. An id of a category that is gone is left out.
     *
     * @param  list<int|null>  $ids  the category of each article, null for none
     * @return array<int, CategoryDescription>
     */
    public function handle(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (?int $id): bool => $id !== null)));

        if ($ids === []) {
            return [];
        }

        $described = [];

        foreach (Category::query()->whereKey($ids)->get() as $category) {
            $described[$category->id] = new CategoryDescription($category->id, $category->name, $category->slug);
        }

        return $described;
    }
}
