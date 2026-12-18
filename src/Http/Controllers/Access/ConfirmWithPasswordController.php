<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\ConfirmWithPassword;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;
use Made\CmsPackage\Http\Requests\Access\ConfirmWithPasswordRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor confirms it is them with the password in the window Bevestigen of Je account.
 */
final class ConfirmWithPasswordController
{
    public function __invoke(ConfirmWithPasswordRequest $request): RedirectResponse
    {
        try {
            ConfirmWithPassword::run($request->toData());
        } catch (ConfirmationRejected $exception) {
            $request->refuse($exception);
        }

        return AccountRedirect::confirmed($request, $request->for());
    }
}
