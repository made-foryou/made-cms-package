<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\Hash;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasswordConfirmation;
use Made\CmsPackage\Access\Data\RecoveryCodeUse;
use Made\CmsPackage\Access\Enums\ConfirmationFailure;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;

/**
 * Confirms that the logged-in editor is at the keyboard with the password, and with a code from the app or a recovery
 * code when two factor is on, as a login with the password asks.
 */
final class ConfirmWithPassword
{
    use AsAction;

    public function handle(PasswordConfirmation $confirmation): void
    {
        $editor = $confirmation->editor;

        if ($editor->password === null || ! Hash::check($confirmation->password, $editor->password)) {
            throw ConfirmationRejected::for($editor->id, ConfirmationFailure::Password);
        }

        if ($editor->two_factor_confirmed_at === null) {
            return;
        }

        // Checked only after the password, so a wrong password never uses up a code.
        $passes = match (true) {
            $confirmation->twoFactorCode !== null => VerifyTwoFactorCode::run($editor, $confirmation->twoFactorCode),
            $confirmation->recoveryCode !== null => UseRecoveryCode::run(new RecoveryCodeUse($editor, $confirmation->recoveryCode, $confirmation->userAgent)),
            default => false,
        };

        if (! $passes) {
            throw ConfirmationRejected::for($editor->id, ConfirmationFailure::TwoFactor);
        }
    }
}
