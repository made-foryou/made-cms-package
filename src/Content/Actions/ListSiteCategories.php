<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Models\Category;

final class ListSiteCategories
{
    use AsAction;

    /**
     * The categories of a collection as the site lists them, to filter the articles on: in the order of the editor,
     * each with the articles visitors see (PageBuilder::onSite(), as ListArticles reads them), also a category none of
     * them has. The site decides whether it shows an empty one.
     *
     * @return list<CategorySummary>
     */
    public function handle(Collection $collection): array
    {
        return array_values(Category::query()->ofCollection($collection->key())->withArticlesOnSite()->inOrder()->get()
            ->map(fn (Category $category): CategorySummary => new CategorySummary(
                id: $category->id,
                name: $category->name,
                slug: $category->slug,
                articles: (int) $category->getAttribute('articles_count'),
            ))->all());
    }
}
