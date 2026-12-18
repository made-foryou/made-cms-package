<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\ConfirmWithCode;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;
use Made\CmsPackage\Http\Requests\Access\ConfirmWithCodeRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor confirms it is them with the code from the mail in the window Bevestigen of Je account.
 */
final class ConfirmWithCodeController
{
    public function __invoke(ConfirmWithCodeRequest $request): RedirectResponse
    {
        try {
            ConfirmWithCode::run($request->toData());
        } catch (ConfirmationRejected) {
            $request->refuse();
        }

        return AccountRedirect::confirmed($request, $request->for());
    }
}
