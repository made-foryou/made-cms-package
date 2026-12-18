<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\RegenerateRecoveryCodes;
use Made\CmsPackage\Access\Exceptions\TwoFactorNotEnabled;
use Made\CmsPackage\Http\Requests\Access\RegenerateRecoveryCodesRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor makes new recovery codes in the window of two factor and sees them once. With two factor off, from a page
 * that was open too long, the card Inloggen shows how things stand.
 */
final class RegenerateRecoveryCodesController
{
    public function __invoke(RegenerateRecoveryCodesRequest $request): RedirectResponse
    {
        try {
            $codes = RegenerateRecoveryCodes::run($request->toData());
        } catch (TwoFactorNotEnabled) {
            return redirect()->to(AccountRedirect::login());
        }

        return AccountRedirect::recoveryCodesMade($request, $codes);
    }
}
