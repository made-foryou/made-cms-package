<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Builders\PageBuilder;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\ArticleFilter;
use Made\CmsPackage\Content\Data\ArticleList;
use Made\CmsPackage\Content\Enums\ArticleSelection;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\Page;

final class ListArticles
{
    use AsAction;

    /**
     * One page of the articles of a collection that visitors see, the one place for which those are and their order:
     * the published articles that are not hidden, newest first by the day they appeared, then the highest id. The
     * overview puts the featured articles before the others, the newest never does, and the featured are those alone
     * (ArticleSelection). "On the site" is the status, never the date: an article taken off the site keeps its date.
     * Each is described with its published text, also in the edit mode (DescribeArticles).
     *
     * A page past the last lists nothing and is never read: the site decides what a visitor gets there.
     *
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public function handle(Collection $collection, ArticleFilter $filter): ArticleList
    {
        $page = max(1, $filter->page);
        $perPage = max(1, $filter->perPage);
        $query = Page::query()->articles($collection->key())->published()->visible();

        if ($filter->selection === ArticleSelection::Featured) {
            $query->featured();
        }

        $total = $query->clone()->count();

        if ($page > intdiv(max($total - 1, 0), $perPage) + 1) {
            return new ArticleList([], $page, $perPage, $total);
        }

        return new ArticleList(
            DescribeArticles::run(array_values(self::ordered($query, $filter->selection)->forPage($page, $perPage)->get()->all())),
            $page,
            $perPage,
            $total,
        );
    }

    private static function ordered(PageBuilder $query, ArticleSelection $selection): PageBuilder
    {
        return ($selection === ArticleSelection::Overview ? $query->featuredFirst() : $query)->newestFirst();
    }
}
