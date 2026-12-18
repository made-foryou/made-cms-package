<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\UndoEmailChange;
use Made\CmsPackage\Access\Exceptions\EmailUndoExpired;
use Made\CmsPackage\Http\Launcher\EmailUndoPage;
use Made\CmsPackage\Http\Requests\Access\UndoEmailChangeRequest;

/**
 * The button behind "Dit was ik niet": puts the old address back, without logging anyone in.
 */
final class EmailUndoConfirmController
{
    public function __invoke(UndoEmailChangeRequest $request): Response
    {
        try {
            $change = UndoEmailChange::run($request->toData());
        } catch (EmailUndoExpired) {
            return EmailUndoPage::expired($request);
        }

        return EmailUndoPage::done($request, $change);
    }
}
