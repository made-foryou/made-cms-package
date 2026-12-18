<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\TurnOffTwoFactor;
use Made\CmsPackage\Access\Exceptions\TwoFactorNotEnabled;
use Made\CmsPackage\Http\Requests\Access\TurnOffTwoFactorRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor turns two factor off in its window of Je account. Off already, from a page that was open too long, the
 * card Inloggen shows how things stand.
 */
final class TurnOffTwoFactorController
{
    public function __invoke(TurnOffTwoFactorRequest $request): RedirectResponse
    {
        try {
            TurnOffTwoFactor::run($request->toData());
        } catch (TwoFactorNotEnabled) {
            return redirect()->to(AccountRedirect::login());
        }

        return AccountRedirect::twoFactorDisabled();
    }
}
