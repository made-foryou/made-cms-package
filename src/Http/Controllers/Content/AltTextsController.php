<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Content\Actions\OpenAltOverview;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowAltTextsRequest;
use Made\CmsPackage\Http\Responses\AltRedirect;
use Made\CmsPackage\Http\Responses\AltTextsResponse;

/**
 * Alt-teksten: the images without an alt text, one at a time, with what they show and where they are.
 */
final class AltTextsController
{
    public function __invoke(ShowAltTextsRequest $request): Response
    {
        $editor = Visitor::requireEditor($request);

        return AltTextsResponse::make($editor, ListScreens::run($editor), OpenAltOverview::run($request->toData()), AltRedirect::justSaved($request));
    }
}
