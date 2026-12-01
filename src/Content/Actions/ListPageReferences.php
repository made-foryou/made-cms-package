<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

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

        return ListLinkReferences::run($link === null ? [] : [$link], except: [$page->id]);
    }
}
