<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Content\Actions\OpenLinksOverview;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowLinksRequest;
use Made\CmsPackage\Http\Responses\LinksRedirect;
use Made\CmsPackage\Http\Responses\LinksResponse;
use Symfony\Component\HttpFoundation\Response;

final class LinksController
{
    public function __invoke(ShowLinksRequest $request): Response
    {
        $editor = Visitor::requireEditor($request);

        return LinksResponse::make(
            $editor,
            ListScreens::run($editor),
            OpenLinksOverview::run($request->toData()),
            $request->shown(),
            LinksRedirect::justDone($request),
            LinksRedirect::roundSaid($request),
        );
    }
}
