<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Forms;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Forms\Actions\FindDefaultRecipient;
use Made\CmsPackage\Forms\Actions\OpenFormsOverview;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Forms\NewFormRequest;
use Made\CmsPackage\Http\Responses\FormCreatedResponse;
use Made\CmsPackage\Http\Responses\FormsRedirect;
use Made\CmsPackage\Http\Responses\NewFormResponse;

/**
 * Nieuw formulier: the steps, or Klaar once right after they made the form.
 */
final class NewFormController
{
    public function __invoke(NewFormRequest $request): Response
    {
        $editor = Visitor::requireEditor($request);
        $screens = ListScreens::run($editor);
        $created = FormsRedirect::justCreated($request);
        $form = $created === null ? null : OpenFormsOverview::run()->find($created);

        return $form === null
            ? NewFormResponse::make($editor, $screens, ListPages::run(), FindDefaultRecipient::run())
            : FormCreatedResponse::make($editor, $screens, $form);
    }
}
