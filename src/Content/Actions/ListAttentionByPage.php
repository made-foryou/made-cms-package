<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagesAttention;
use Made\CmsPackage\Content\Models\Page;

final class ListAttentionByPage
{
    use AsAction;

    /**
     * What every page of the tree asks for attention in a list of pages (the pages screen, later the start page and the
     * menu of the CMS), or every article of a collection (the news screen): the points of ListPageAttention that let a
     * page stand out there, so no list counts an empty page. The pages are read once with their addresses, which the
     * title Google gets needs, and the places of their files without an alt text and of their links with their
     * destinations; a source reads only what is loaded, and what it knows of the other pages comes from these too.
     *
     * @param  string|null  $collection  the key of a collection for its articles; null for the pages of the tree
     */
    public function handle(?string $collection = null): PagesAttention
    {
        $pages = Page::query();
        $all = ($collection === null ? $pages->inTree() : $pages->articles($collection))->with(['route', 'usagesWithoutAlt', 'linkPlaces'])->get();
        $context = MakeAttentionContext::run($all);
        $attention = [];

        foreach ($all as $page) {
            $attention[$page->id] = ListPageAttention::run($page, $context)->inLists();
        }

        return new PagesAttention($attention);
    }
}
