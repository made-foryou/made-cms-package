<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\MovedCategory;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryPosition;
use Made\CmsPackage\Content\Models\Category;

final class MoveCategory
{
    use AsAction;

    /**
     * Puts a category at another place in the list of its collection; the others close up. The order holds at once,
     * on the site too.
     *
     * @param  int  $position  0 for the first place
     *
     * @throws CategoryNotFound
     * @throws InvalidCategoryPosition
     */
    public function handle(int $categoryId, int $position): MovedCategory
    {
        $collection = Category::query()->find($categoryId)->collection ?? throw CategoryNotFound::id($categoryId);

        return DB::transaction(function () use ($categoryId, $collection, $position): MovedCategory {
            Category::query()->ofCollection($collection)->lockedForChange()->ids();
            $category = Category::query()->find($categoryId) ?? throw CategoryNotFound::id($categoryId);
            $others = Category::query()->ofCollection($collection)->whereKeyNot($categoryId)->inOrder()->ids();

            if ($position < 0 || $position > count($others)) {
                throw InvalidCategoryPosition::for($categoryId, $position, count($others));
            }

            array_splice($others, $position, 0, [$categoryId]);
            RenumberCategories::run($others);

            return new MovedCategory($category->id, $category->name, $position, count($others));
        });
    }
}
