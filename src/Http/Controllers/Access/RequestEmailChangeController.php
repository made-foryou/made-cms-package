<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\RequestEmailChange;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Http\Requests\Access\RequestEmailChangeRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor asks for a code on a new address in the window of a new address of Je account.
 */
final class RequestEmailChangeController
{
    public function __invoke(RequestEmailChangeRequest $request): RedirectResponse
    {
        try {
            RequestEmailChange::run($request->toData());
        } catch (EmailChangeRejected $rejection) {
            $request->refuse($rejection);
        }

        return AccountRedirect::emailCodeSent();
    }
}
