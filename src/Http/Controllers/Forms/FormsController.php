<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Forms;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Forms\Actions\OpenFormsOverview;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Forms\ShowFormsRequest;
use Made\CmsPackage\Http\Responses\FormsRedirect;
use Made\CmsPackage\Http\Responses\FormsResponse;

/**
 * The screen Formulieren: every form of the site with how it stands.
 */
final class FormsController
{
    public function __invoke(ShowFormsRequest $request): Response
    {
        $editor = Visitor::requireEditor($request);
        $overview = OpenFormsOverview::run();

        return FormsResponse::make($editor, ListScreens::run($editor), $overview, NameEditors::run($overview->editors()), FormsRedirect::justDone($request));
    }
}
