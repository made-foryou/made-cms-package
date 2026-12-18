<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\ConfirmTwoFactor;
use Made\CmsPackage\Access\Exceptions\TwoFactorCodeRejected;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Http\Requests\Access\ConfirmTwoFactorRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor turns two factor on in its window of Je account and gets the recovery codes to keep. On already, or without
 * a password, from a page that was open too long, the card Inloggen shows how things stand.
 */
final class ConfirmTwoFactorController
{
    public function __invoke(ConfirmTwoFactorRequest $request): RedirectResponse
    {
        try {
            $codes = ConfirmTwoFactor::run($request->toData());
        } catch (TwoFactorCodeRejected) {
            $request->refuseCode();
        } catch (TwoFactorSetupNotAllowed) {
            return redirect()->to(AccountRedirect::login());
        }

        return AccountRedirect::twoFactorEnabled($request, $codes);
    }
}
