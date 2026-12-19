<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\RemovePasskey;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Http\Requests\Access\RemovePasskeyRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * Removes a passkey of the editor. One that is gone, from a page that was open too long, leaves the card Inloggen as
 * it stands.
 */
final class RemovePasskeyController
{
    public function __invoke(RemovePasskeyRequest $request): RedirectResponse
    {
        try {
            $name = RemovePasskey::run($request->toData());
        } catch (PasskeyRejected) {
            return redirect()->to(AccountRedirect::login());
        }

        return AccountRedirect::passkeyRemoved($name);
    }
}
