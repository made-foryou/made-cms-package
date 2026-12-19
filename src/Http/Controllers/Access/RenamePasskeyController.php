<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\RenamePasskey;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Http\Requests\Access\RenamePasskeyRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * Gives a passkey of the editor a name. One that is gone, from a page that was open too long, leaves the card
 * Inloggen as it stands.
 */
final class RenamePasskeyController
{
    public function __invoke(RenamePasskeyRequest $request): RedirectResponse
    {
        try {
            $passkey = RenamePasskey::run($request->toData());
        } catch (PasskeyRejected) {
            return redirect()->to(AccountRedirect::login());
        }

        return AccountRedirect::passkeyNamed($request, $passkey);
    }
}
