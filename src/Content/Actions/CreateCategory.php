<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Data\NewCategory;
use Made\CmsPackage\Content\Exceptions\CategoryNameTaken;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Content\Models\Category;

final class CreateCategory
{
    use AsAction;

    /**
     * The room for a slug in cms_categories.slug.
     */
    private const int SLUG_LENGTH = 60;

    /**
     * How often a new category is tried again after the database refused it, when another category took its slug
     * meanwhile.
     */
    private const int ATTEMPTS = 3;

    /**
     * Makes a category of the articles of a collection, at the bottom of its list. The articles that are there stay
     * without one. Its slug is made from the name; when another category of the collection holds it, the first free
     * one of -2, -3….
     *
     * @throws CategoryNameTaken when another category of the collection has the name, in any capitals
     * @throws InvalidCategoryName
     * @throws CategoryNameTooLong
     */
    public function handle(NewCategory $category): Category
    {
        $name = CategoryName::fromString($category->name);

        for ($attempt = 1; ; $attempt++) {
            $this->refuseTakenName($category->collection, $name);

            try {
                // Its own transaction: a refusal of a unique key, when another category took the name or the slug
                // meanwhile, aborts nothing around it on PostgreSQL.
                return DB::transaction(fn (): Category => Category::query()->create([
                    'collection' => $category->collection,
                    'name' => $name->value,
                    'name_key' => $name->key(),
                    'slug' => $this->freeSlug($category->collection, $name),
                    'position' => (Category::query()->ofCollection($category->collection)->highestPosition() ?? -1) + 1,
                ]));
            } catch (UniqueConstraintViolationException $refused) {
                if ($attempt === self::ATTEMPTS) {
                    throw $refused;
                }
            }
        }
    }

    private function refuseTakenName(string $collection, CategoryName $name): void
    {
        $other = Category::query()->ofCollection($collection)->named($name)->first();

        if ($other !== null) {
            throw CategoryNameTaken::by($other->id, $other->name);
        }
    }

    /**
     * The slug of the name, or the first of -2, -3… no category of the collection holds, each cut short to fit.
     */
    private function freeSlug(string $collection, CategoryName $name): string
    {
        $taken = array_flip(Category::query()->ofCollection($collection)->slugs());
        $base = $name->slug();

        for ($number = 1; ; $number++) {
            $suffix = $number === 1 ? '' : '-'.$number;
            $slug = rtrim(substr($base, 0, self::SLUG_LENGTH - strlen($suffix)), '-').$suffix;

            if (! isset($taken[$slug])) {
                return $slug;
            }
        }
    }
}
