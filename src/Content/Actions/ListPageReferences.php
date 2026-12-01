<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

final class ListPageReferences
{
    use AsAction;

    /**
     * What points at a page through its destination: the other pages that link to it in their published strips or
     * their draft (both follow when it goes), never a page in the bin, and the redirects to it.
     */
    public function handle(Page $page): PageReferences
    {
        $link = Link::query()->withKey(LinkTarget::page($page->id)->key())->first();

        if ($link === null) {
            return new PageReferences(pages: [], links: 0, redirects: 0);
        }

        $ids = LinkUsage::query()->ofLink($link)
            ->where('page_id', '!=', $page->id)
            ->whereIn('page_id', Page::query()->select('id'))
            ->distinct()
            ->pluck('page_id')
            ->all();

        $pages = array_values(Page::query()->whereKey($ids)->orderBy('title')->orderBy('id')->get()
            ->map(static fn (Page $each): ReferringPage => new ReferringPage($each->id, $each->title))
            ->all());

        return new PageReferences(
            pages: $pages,
            links: LinkUsage::query()->ofLink($link)->whereIn('page_id', $ids)->placeCount(),
            redirects: Redirect::query()->pointingAt($link)->count(),
        );
    }
}
