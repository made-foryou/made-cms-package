<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\TwoFactorSetup;
use Made\CmsPackage\Access\Data\TwoFactorSetupRequest;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Support\Site;
use PragmaRX\Google2FA\Google2FA;

/**
 * Makes a new authenticator secret to scan, for an editor with a password and without two factor. It stores nothing:
 * the secret only counts once the app shows a code for it (ConfirmTwoFactor), so nobody can leave a secret waiting in
 * the account for its owner to scan later.
 */
final class StartTwoFactorSetup
{
    use AsAction;

    public function __construct(
        private readonly Google2FA $google2fa,
    ) {}

    public function handle(TwoFactorSetupRequest $request): TwoFactorSetup
    {
        $editor = $request->editor;

        if ($editor->password === null || $editor->password === '') {
            throw TwoFactorSetupNotAllowed::noPassword($editor->id);
        }

        if ($editor->two_factor_confirmed_at !== null) {
            throw TwoFactorSetupNotAllowed::alreadyEnabled($editor->id);
        }

        $secret = $this->google2fa->generateSecretKey(32);

        return new TwoFactorSetup(
            secret: $secret,
            otpauthUrl: $this->google2fa->getQRCodeUrl(Site::name(), $editor->email, $secret),
        );
    }
}
