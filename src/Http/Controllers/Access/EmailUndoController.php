<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\FindEmailUndo;
use Made\CmsPackage\Http\Launcher\EmailUndoPage;
use Made\CmsPackage\Http\Requests\Access\UndoEmailChangeRequest;

/**
 * Opening "Dit was ik niet" from the mail only shows a button: mail scanners open links before the editor does, and
 * must never put an address back.
 */
final class EmailUndoController
{
    public function __invoke(UndoEmailChangeRequest $request): Response
    {
        $change = FindEmailUndo::run($request->toLink());

        return $change === null
            ? EmailUndoPage::expired($request)
            : EmailUndoPage::confirm($request, $change, $request->token());
    }
}
