<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\PlannedArticleDescription;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

final class ListPlannedArticles
{
    use AsAction;

    /**
     * The planned articles of a collection that visitors may see coming, the first moment first: the one way a planned
     * article reaches a visitor. Planned is what ArticleState calls it, a draft with a moment, also one taken off the
     * site that is planned again; a published article with a planned change is on the site already. Only the title,
     * the moment, the photo and the category are read (forPlannedList), so the text of a draft never leaves the
     * database. A category narrows them to its articles, as in ListArticles; one that is not there filters nothing.
     *
     * @return list<PlannedArticleDescription>
     *
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public function handle(Collection $collection, ?string $category = null): array
    {
        $query = Page::query()->articles($collection->key())->planned()->visible();
        $categoryId = $category === null ? null : Category::query()->ofCollection($collection->key())->idWithSlug($category);

        if ($categoryId !== null) {
            $query->inCategory($categoryId);
        }

        $pages = array_values($query->forPlannedList()->soonestFirst()->get()->all());
        $photos = FindMedia::run(array_values(array_filter(array_map(fn (Page $page): ?int => $page->photo_id, $pages))));
        $categories = DescribeCategories::run(array_map(fn (Page $page): ?int => $page->category_id, $pages));
        $planned = [];

        foreach ($pages as $page) {
            if ($page->publish_at !== null) {
                $planned[] = new PlannedArticleDescription(
                    id: $page->id,
                    title: $page->title,
                    publishAt: $page->publish_at,
                    photo: $page->photo_id === null ? null : $photos->image($page->photo_id)?->image(),
                    category: $page->category_id === null ? null : $categories[$page->category_id] ?? null,
                );
            }
        }

        return $planned;
    }
}
