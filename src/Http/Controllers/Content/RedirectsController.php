<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Content\Actions\OpenRedirectsOverview;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowRedirectsRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;
use Made\CmsPackage\Http\Responses\RedirectsResponse;
use Symfony\Component\HttpFoundation\Response;

final class RedirectsController
{
    public function __invoke(ShowRedirectsRequest $request): Response
    {
        $editor = Visitor::requireEditor($request);
        $overview = OpenRedirectsOverview::run($request->toData());
        $creator = $overview->redirect?->createdBy;

        return RedirectsResponse::make(
            $editor,
            ListScreens::run($editor),
            $overview,
            $request->editing(),
            $creator === null ? [] : NameEditors::run([$creator]),
            RedirectsRedirect::justDone($request),
        );
    }
}
