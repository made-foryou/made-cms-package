<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\ConfirmEmailChange;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Http\Requests\Access\ConfirmEmailChangeRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor changes the address with the code from the mail on the new address, in the window of the code of Je
 * account.
 */
final class ConfirmEmailChangeController
{
    public function __invoke(ConfirmEmailChangeRequest $request): RedirectResponse
    {
        try {
            $change = ConfirmEmailChange::run($request->toData());
        } catch (EmailChangeRejected $rejection) {
            $request->refuse($rejection);
        }

        return AccountRedirect::emailChanged($change);
    }
}
