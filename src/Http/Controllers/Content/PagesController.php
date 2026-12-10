<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\ListDeletedPages;
use Made\CmsPackage\Content\Actions\OpenPagesOverview;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowPagesRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;
use Made\CmsPackage\Http\Responses\PagesResponse;

/**
 * The pages screen: a block per menu of the site with how each page stands, the pages in no menu, and the deleted
 * pages that can be restored.
 */
final class PagesController
{
    public function __invoke(ShowPagesRequest $request, Menus $menus, PageTypes $types): Response
    {
        $editor = Visitor::requireEditor($request);
        $overview = OpenPagesOverview::run($request->toData());

        return PagesResponse::make(
            editor: $editor,
            screens: ListScreens::run($editor),
            overview: $overview,
            names: NameEditors::run($overview->tree->editors()),
            deleted: ListDeletedPages::run()->inTree(),
            menus: $menus,
            types: $types,
            changed: PageRedirect::justChangedMenu($request),
            tagged: PageRedirect::justSavedTags($request),
        );
    }
}
