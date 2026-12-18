<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Builders\PageBuilder;
use Made\CmsPackage\Content\Data\RecentWork;
use Made\CmsPackage\Content\Data\RecentWorkQuery;
use Made\CmsPackage\Content\Models\Page;

final class ListRecentWork
{
    use AsAction;

    /**
     * The pages and articles the editor changed last (updated_by), the newest first: what "Verder waar je was?" offers.
     * Only the kinds the query asks for; a deleted page is never in it.
     *
     * @return list<RecentWork>
     */
    public function handle(RecentWorkQuery $query): array
    {
        if (! $query->pages && ! $query->articles || $query->limit < 1) {
            return [];
        }

        $pages = Page::query()
            ->editedBy($query->editorId)
            ->when(! $query->pages, fn (PageBuilder $pages): PageBuilder => $pages->articles())
            ->when(! $query->articles, fn (PageBuilder $pages): PageBuilder => $pages->inTree())
            ->recentlyEdited()
            ->limit($query->limit)
            ->get();

        $work = [];

        foreach ($pages as $page) {
            $work[] = new RecentWork(
                id: $page->id,
                title: $page->title,
                collection: $page->collection,
                status: $page->status,
                hidden: $page->hidden,
                publishAt: $page->publish_at,
                updatedAt: CarbonImmutable::instance($page->updated_at ?? now()),
            );
        }

        return $work;
    }
}
