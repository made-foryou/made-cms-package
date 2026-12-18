<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\RenameEditor;
use Made\CmsPackage\Http\Requests\Access\RenameEditorRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor gives themselves another name in the card Naam of Je account.
 */
final class RenameEditorController
{
    public function __invoke(RenameEditorRequest $request): RedirectResponse
    {
        RenameEditor::run($request->toData());

        return AccountRedirect::renamed();
    }
}
