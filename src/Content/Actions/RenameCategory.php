<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\CategoryDestination;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Data\RenamedCategory;
use Made\CmsPackage\Content\Exceptions\CategoryNameTaken;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Content\Models\Category;

final class RenameCategory
{
    use AsAction;

    /**
     * Gives a category another name; its slug stays, so an address of the site that filters on it keeps working. A
     * name another category of the collection has, in any capitals, is refused, unless the editor confirmed putting
     * the two together: then the category is taken away with that category as the destination of its articles, which
     * keeps its own name and slug (DeleteCategory).
     *
     * @param  bool  $merge  whether the editor confirmed putting it together with the category that has the name
     *
     * @throws CategoryNotFound
     * @throws CategoryNameTaken when another category has the name and the editor did not confirm putting them together
     * @throws InvalidCategoryName
     * @throws CategoryNameTooLong
     */
    public function handle(int $categoryId, string $name, bool $merge = false): RenamedCategory
    {
        $name = CategoryName::fromString($name);
        $category = Category::query()->find($categoryId) ?? throw CategoryNotFound::id($categoryId);
        $other = Category::query()->ofCollection($category->collection)->named($name)->whereKeyNot($category->id)->first();

        if ($other !== null && $merge) {
            $deleted = DeleteCategory::run($category->id, CategoryDestination::category($other->id));

            return new RenamedCategory($category->name, $deleted->destination ?? $other, merged: true, articles: $deleted->articles);
        }

        if ($other !== null) {
            throw CategoryNameTaken::by($other->id, $other->name);
        }

        try {
            // Its own transaction: a refusal of the unique key, when another category took the name meanwhile, aborts
            // nothing around it on PostgreSQL.
            return DB::transaction(function () use ($categoryId, $name): RenamedCategory {
                $category = Category::query()->whereKey($categoryId)->lockedForChange()->first() ?? throw CategoryNotFound::id($categoryId);
                $from = $category->name;

                $category->update(['name' => $name->value, 'name_key' => $name->key()]);

                return new RenamedCategory($from, $category, merged: false, articles: 0);
            });
        } catch (UniqueConstraintViolationException) {
            $other = Category::query()->ofCollection($category->collection)->named($name)->first();

            throw CategoryNameTaken::by($other->id ?? $categoryId, $other->name ?? $name->value);
        }
    }
}
