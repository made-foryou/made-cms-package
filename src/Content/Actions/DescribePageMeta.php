<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageMeta;
use Made\CmsPackage\Content\Data\ServedAddress;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Site;

final class DescribePageMeta
{
    use AsAction;

    public function __construct(
        private readonly ServedAddress $served,
    ) {}

    /**
     * What the head of a page tells Google and an app that shows a shared link to it: the title of MakeGoogleTitle and
     * the description of MakeGoogleDescription (an article without one of its own follows its summary). The canonical address comes from the url of the site, never from the Host of
     * the request, so every form of the address (with or without www, http) leads Google to the same one. The page the
     * request serves keeps the prefix of its route group in it ("/nl/over-ons"). A hidden page is never for Google,
     * whatever its own switch says; the switch counts again once visitors see the page. The image of a shared link
     * (DescribeShareImage) holds for every page, also one Google may not show: sharing is apart from search.
     */
    public function handle(Page $page): PageMeta
    {
        $path = $this->served->pageId === $page->id ? $this->served->path : $page->route?->path;

        return new PageMeta(
            title: MakeGoogleTitle::run($page),
            description: MakeGoogleDescription::run($page),
            canonical: $path === null ? null : Site::url($path),
            indexable: $page->indexable && ! $page->hidden,
            image: DescribeShareImage::run($page)->shown(),
            siteName: Site::name(),
        );
    }
}
