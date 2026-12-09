<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\DeletedPage;
use Made\CmsPackage\Content\Data\DeletedPages;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Page;

final class ListDeletedPages
{
    use AsAction;

    /**
     * The overview page of each collection, once looked up.
     *
     * @var array<string, Page|null>
     */
    private array $overviews = [];

    /**
     * The deleted pages that can still be restored, most recently deleted first, with the address each gets back:
     * the pages of the tree and the articles of a collection, which DeletedPages::inTree() and ofCollection() part.
     * A page of the tree comes back under its parent, an article under the overview page there is now
     * (FindArticleOverviewPage) and not while there is none. It reads every page, deleted or not, without its strips:
     * the address of a page runs through the pages above it.
     */
    public function handle(): DeletedPages
    {
        $this->overviews = [];
        $pages = Page::query()->withTrashed()->with('route')->recentlyDeleted()
            ->get(['id', 'parent_id', 'title', 'slug', 'status', 'collection', 'deleted_at'])->keyBy('id');

        return new DeletedPages(array_values($pages
            ->filter(static fn (Page $page): bool => $page->trashed())
            ->map(fn (Page $page): DeletedPage => new DeletedPage(
                id: $page->id,
                title: $page->title,
                slug: $page->slug,
                formerPath: $this->formerPath($page, $pages),
                status: $page->status,
                deletedAt: CarbonImmutable::instance($page->deleted_at ?? now()),
                parentId: $page->parent_id,
                parentDeleted: $this->parentGone($page, $pages),
                collection: $page->collection,
            ))
            ->all()));
    }

    /**
     * Whether the page has to wait: its parent is deleted, or the article has no overview page to go under.
     *
     * @param  Collection<int, Page>  $pages  every page, deleted or not, by id
     */
    private function parentGone(Page $page, Collection $pages): bool
    {
        if ($page->collection !== null) {
            return $this->overviewOf($page) === null;
        }

        return $page->parent_id !== null && ($pages->get($page->parent_id)?->trashed() ?? false);
    }

    /**
     * The address an article gets under its overview page; else that of the nearest page above that is not deleted,
     * followed by the slugs from there down.
     *
     * @param  Collection<int, Page>  $pages  every page, deleted or not, by id
     */
    private function formerPath(Page $page, Collection $pages): PagePath
    {
        $overview = $page->collection === null ? null : $this->overviewOf($page);

        if ($overview?->route !== null) {
            return PagePath::fromString($overview->route->path)->child($page->slug);
        }

        $slugs = [$page->slug];
        $ancestor = $page->parent_id === null ? null : $pages->get($page->parent_id);

        while ($ancestor !== null && $ancestor->trashed()) {
            array_unshift($slugs, $ancestor->slug);
            $ancestor = $ancestor->parent_id === null ? null : $pages->get($ancestor->parent_id);
        }

        return PagePath::fromString((string) $ancestor?->route?->path.'/'.implode('/', $slugs));
    }

    private function overviewOf(Page $article): ?Page
    {
        $collection = (string) $article->collection;

        if (! array_key_exists($collection, $this->overviews)) {
            $this->overviews[$collection] = FindArticleOverviewPage::run($article);
        }

        return $this->overviews[$collection];
    }
}
