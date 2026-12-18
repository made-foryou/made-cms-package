<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\SetPassword;
use Made\CmsPackage\Access\Exceptions\PasswordRejected;
use Made\CmsPackage\Http\Requests\Access\SetPasswordRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor sets or changes the password in its window of Je account, which logs out the other devices.
 */
final class SetPasswordController
{
    public function __invoke(SetPasswordRequest $request): RedirectResponse
    {
        try {
            $replaced = SetPassword::run($request->toData());
        } catch (PasswordRejected $exception) {
            $request->refuse($exception);
        }

        return AccountRedirect::passwordSaved($request, $replaced);
    }
}
