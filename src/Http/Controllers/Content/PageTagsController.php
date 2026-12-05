<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Content\Actions\ListPageTags;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowPageTagsRequest;
use Made\CmsPackage\Http\Responses\PageTagsResponse;
use Made\CmsPackage\Http\Responses\TagsRedirect;

/**
 * The screen Tags under the pages: every tag with its number of pages, to rename, put together or take away.
 */
final class PageTagsController
{
    public function __invoke(ShowPageTagsRequest $request): Response
    {
        $editor = Visitor::requireEditor($request);

        return PageTagsResponse::make(
            editor: $editor,
            screens: ListScreens::run($editor),
            tags: ListPageTags::run(),
            done: TagsRedirect::justDone($request),
            merge: $request->mergeQuestion(),
        );
    }
}
