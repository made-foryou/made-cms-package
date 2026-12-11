<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\Categories;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

final class ListCategories
{
    use AsAction;

    /**
     * The categories of a collection in the order of the editor, each with its articles that are not deleted, the
     * articles without one, and the one used most: the first in the order of the ones with the most articles.
     */
    public function handle(string $collection): Categories
    {
        $all = [];

        foreach (Category::query()->ofCollection($collection)->withArticleCounts()->inOrder()->get() as $category) {
            $all[] = new CategorySummary($category->id, $category->name, $category->slug, (int) $category->getAttribute('articles_count'));
        }

        return new Categories($all, Page::query()->articles($collection)->withoutCategory()->count(), $this->mostUsed($all));
    }

    /**
     * @param  list<CategorySummary>  $categories  in the order of the editor
     */
    private function mostUsed(array $categories): ?int
    {
        $most = null;

        foreach ($categories as $category) {
            if ($most === null || $category->articles > $most->articles) {
                $most = $category;
            }
        }

        return $most?->id;
    }
}
