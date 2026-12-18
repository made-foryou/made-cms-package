<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\RemovePassword;
use Made\CmsPackage\Access\Exceptions\PasswordNotSet;
use Made\CmsPackage\Http\Requests\Access\RemovePasswordRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor removes the password (and two factor with it) in its window of Je account, which logs out the other
 * devices. Without a password, from a page that was open too long, the card Inloggen shows how things stand.
 */
final class RemovePasswordController
{
    public function __invoke(RemovePasswordRequest $request): RedirectResponse
    {
        try {
            $twoFactorOff = RemovePassword::run($request->toData());
        } catch (PasswordNotSet) {
            return redirect()->to(AccountRedirect::login());
        }

        return AccountRedirect::passwordRemoved($request, $twoFactorOff);
    }
}
