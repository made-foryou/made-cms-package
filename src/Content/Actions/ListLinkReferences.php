<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

final class ListLinkReferences
{
    use AsAction;

    /**
     * What points at any of these destinations: the pages that link to one in their published strips or their draft
     * (both follow when the destination is replaced), never a page in the bin, by name; their places; and the
     * redirects to one.
     *
     * @param  list<Link>  $links
     * @param  list<int>  $except  the pages left out, such as the page the destinations are of
     */
    public function handle(array $links, array $except = []): PageReferences
    {
        if ($links === []) {
            return new PageReferences(pages: [], links: 0, redirects: 0);
        }

        [$first, $others] = [$links[0], array_slice($links, 1)];

        $ids = LinkUsage::query()->ofLink($first, ...$others)
            ->whereNotIn('page_id', $except)
            ->whereIn('page_id', Page::query()->select('id'))
            ->distinct()
            ->pluck('page_id')
            ->all();

        $pages = array_values(Page::query()->whereKey($ids)->orderBy('title')->orderBy('id')->get()
            ->map(static fn (Page $each): ReferringPage => new ReferringPage($each->id, $each->title))
            ->all());

        return new PageReferences(
            pages: $pages,
            links: LinkUsage::query()->ofLink($first, ...$others)->whereIn('page_id', $ids)->placeCount(),
            redirects: Redirect::query()->pointingAt($first, ...$others)->count(),
        );
    }
}
