<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\OpenNewsOverview;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowNewsRequest;
use Made\CmsPackage\Http\Responses\NewsResponse;
use Made\CmsPackage\Http\Responses\UpcomingScreenResponse;

/**
 * The news screen: every article of the collection of the site. A site without a collection keeps the screen that
 * says it is coming.
 */
final class NewsController
{
    public function __invoke(ShowNewsRequest $request, Collections $collections, PageTypes $types): Response
    {
        $editor = Visitor::requireEditor($request);
        $screens = ListScreens::run($editor);
        $collection = $collections->all()[0] ?? null;

        if ($collection === null) {
            return UpcomingScreenResponse::make($editor, $screens, Screen::News);
        }

        $overview = OpenNewsOverview::run($collection, $request->toData());

        return NewsResponse::make($editor, $screens, $collection, $overview, $request->shown(), NameEditors::run($overview->editors()), $types);
    }
}
