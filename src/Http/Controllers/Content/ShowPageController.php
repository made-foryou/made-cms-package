<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\DescribePageLinks;
use Made\CmsPackage\Content\Actions\DescribePageMeta;
use Made\CmsPackage\Content\Actions\DescribePageRemoval;
use Made\CmsPackage\Content\Actions\DescribeShareImage;
use Made\CmsPackage\Content\Actions\FindFormerAddress;
use Made\CmsPackage\Content\Actions\FindGooglebotVisit;
use Made\CmsPackage\Content\Actions\FindMediaFolder;
use Made\CmsPackage\Content\Actions\ListEditableStrips;
use Made\CmsPackage\Content\Actions\ListOfferedPageTypes;
use Made\CmsPackage\Content\Actions\ListOtherMenus;
use Made\CmsPackage\Content\Actions\ListPageAttention;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Actions\ListPageTags;
use Made\CmsPackage\Content\Actions\ListPageVersions;
use Made\CmsPackage\Content\Actions\ListParentOptions;
use Made\CmsPackage\Content\Actions\MakeFallbackTitle;
use Made\CmsPackage\Content\Actions\SummarizePage;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowPageRequest;
use Made\CmsPackage\Http\Responses\PageCreatedResponse;
use Made\CmsPackage\Http\Responses\PageRedirect;
use Made\CmsPackage\Http\Responses\ShowPageResponse;
use Made\CmsPackage\Http\Session\MediaFolderMemory;

/**
 * One page: what it asks for attention, its basics with its tags, what is on it, how Google sees it, how a shared link shows it, the
 * pages under it, its files, its links from and to it, its versions, removing it and the page in short. The links read
 * after the attention, which loads the places of the links of the page already. Right after the wizard: that it is ready.
 */
final class ShowPageController
{
    public function __invoke(ShowPageRequest $request, Page $page, PageTypes $types, Menus $menus): Response
    {
        $editor = Visitor::requireEditor($request);
        $screens = ListScreens::run($editor);
        $pages = ListPages::run();
        $otherMenus = ListOtherMenus::run();

        if (PageRedirect::justCreated($request, $page)) {
            return PageCreatedResponse::make($editor, $screens, $page, $pages, ListEditableStrips::run($page), $menus, $otherMenus);
        }

        $summary = SummarizePage::run($page, $pages);
        $history = ListPageVersions::run($page);

        return ShowPageResponse::make(
            editor: $editor,
            screens: $screens,
            page: $page,
            pages: $pages,
            parents: ListParentOptions::run($page),
            meta: DescribePageMeta::run($page),
            googleSeen: FindGooglebotVisit::run($page),
            fallbackTitle: MakeFallbackTitle::run($page),
            metaSaved: PageRedirect::justSavedMeta($request, $page),
            share: DescribeShareImage::run($page),
            folder: FindMediaFolder::run(MediaFolderMemory::of($request)->id()),
            shareSaved: PageRedirect::justSavedShare($request, $page),
            attention: ListPageAttention::run($page),
            types: $types,
            offeredTypes: ListOfferedPageTypes::run($page),
            summary: $summary,
            history: $history,
            restored: PageRedirect::justRestoredVersion($request, $page),
            names: NameEditors::run([...$summary->editors(), ...$history->editors()]),
            removal: DescribePageRemoval::run($page, $pages),
            links: DescribePageLinks::run($page),
            formerAddress: FindFormerAddress::run($page),
            moved: PageRedirect::justMoved($request, $page),
            menus: $menus,
            otherMenus: $otherMenus,
            tags: ListPageTags::run(),
            removalStep: $request->removalStep(),
            removalChoice: $request->removalChoice(),
        );
    }
}
