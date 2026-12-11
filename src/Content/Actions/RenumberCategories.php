<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Category;

final class RenumberCategories
{
    use AsAction;

    /**
     * Gives the categories of a collection the places 0, 1, 2… in the given order. A category that keeps its place is
     * not touched; a new place does not move updated_at, which says when an editor last named it.
     *
     * @param  list<int>  $categoryIds  every category of the collection in its new order
     */
    public function handle(array $categoryIds): void
    {
        foreach ($categoryIds as $position => $categoryId) {
            Category::query()->whereKey($categoryId)->where('position', '!=', $position)->toBase()->update(['position' => $position]);
        }
    }
}
