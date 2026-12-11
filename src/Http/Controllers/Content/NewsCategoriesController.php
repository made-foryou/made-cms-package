<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Content\Actions\ListCategories;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Http\Cms\CategoryScreen;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowCategoriesRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;
use Made\CmsPackage\Http\Responses\CategoriesResponse;

/**
 * The screen Categorieën under Nieuws: every category of the news in its own order, with what one card opens.
 */
final class NewsCategoriesController
{
    public function __invoke(ShowCategoriesRequest $request, Collections $collections): Response
    {
        $editor = Visitor::requireEditor($request);

        return CategoriesResponse::make(
            editor: $editor,
            screens: ListScreens::run($editor),
            categories: ListCategories::run(CategoryScreen::collection($collections)),
            done: CategoriesRedirect::justDone($request),
            merge: $request->mergeQuestion(),
            renaming: $request->renaming(),
            deleting: $request->deleting(),
        );
    }
}
