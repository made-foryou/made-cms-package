<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\CategoryDestination;
use Made\CmsPackage\Content\Data\DeletedCategory;
use Made\CmsPackage\Content\Exceptions\CategoryDestinationMissing;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

final class DeleteCategory
{
    use AsAction;

    /**
     * Takes a category away. Its articles, deleted ones too so that one comes back right when it is restored, go to
     * the destination the editor chose: another category of the collection, or none. A category whose articles are all
     * deleted needs no choice; they keep none. The others close up. Who changed an article last and when stays: the
     * article itself did not change.
     *
     * @param  CategoryDestination|null  $to  null when the editor chose nothing
     *
     * @throws CategoryNotFound when the category or the destination is not there, or the destination is the category
     * @throws CategoryDestinationMissing when articles that are not deleted have the category and nothing is chosen
     */
    public function handle(int $categoryId, ?CategoryDestination $to): DeletedCategory
    {
        $collection = Category::query()->find($categoryId)->collection ?? throw CategoryNotFound::id($categoryId);

        return DB::transaction(function () use ($categoryId, $collection, $to): DeletedCategory {
            // A fixed order: the articles by id, then the categories by id.
            Page::query()->lockedForChange(Page::query()->withTrashed()->inCategory($categoryId)->ids())->pluck('id');
            $categories = Category::query()->ofCollection($collection)->lockedForChange()->get();
            $category = $categories->find($categoryId) ?? throw CategoryNotFound::id($categoryId);

            $articles = Page::query()->inCategory($category->id)->count();
            $destination = $this->destination($categories, $category, $to, $articles);

            Page::query()->withTrashed()->inCategory($category->id)->toBase()->update(['category_id' => $destination?->id]);
            $category->delete();
            RenumberCategories::run(Category::query()->ofCollection($collection)->inOrder()->ids());

            return new DeletedCategory($category->name, $articles, $destination);
        });
    }

    /**
     * @param  EloquentCollection<int, Category>  $categories  every category of the collection
     */
    private function destination(EloquentCollection $categories, Category $category, ?CategoryDestination $to, int $articles): ?Category
    {
        if ($to === null && $articles > 0) {
            throw CategoryDestinationMissing::for($category->id, $articles);
        }

        if ($to?->categoryId === null) {
            return null;
        }

        $destination = $categories->find($to->categoryId);

        if ($destination === null || $destination->is($category)) {
            throw CategoryNotFound::id($to->categoryId);
        }

        return $destination;
    }
}
