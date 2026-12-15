<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Content\Actions\ListArticleChoices;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Requests\Content\ArticleChoicesRequest;
use Made\CmsPackage\Http\Responses\ArticleChoicesResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The articles the picker of a link offers, newest first; a site without a collection has none to offer. The page is
 * bound only for the middleware of the edit shell, which opens the route for whoever edits it.
 */
final class ArticleChoicesController
{
    public function __invoke(ArticleChoicesRequest $request, Collections $collections, Page $page): JsonResponse
    {
        $collection = $collections->first() ?? abort(Response::HTTP_NOT_FOUND);

        return ArticleChoicesResponse::listed(ListArticleChoices::run($collection, $request->toData()));
    }
}
