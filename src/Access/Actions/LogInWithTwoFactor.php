<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\LoginResult;
use Made\CmsPackage\Access\Data\RecoveryCodeUse;
use Made\CmsPackage\Access\Data\TwoFactorLogin;
use Made\CmsPackage\Access\Enums\LoginMethod;
use Made\CmsPackage\Access\Enums\LoginStatus;
use Made\CmsPackage\Access\Exceptions\TwoFactorCodeRejected;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Finishes a password login with a code from the authenticator app, or with a recovery code that then stops working.
 */
final class LogInWithTwoFactor
{
    use AsAction;

    public function handle(TwoFactorLogin $login): LoginResult
    {
        $editor = Editor::query()->find($login->editorId);

        if ($editor === null || $editor->two_factor_confirmed_at === null || ! $this->passes($editor, $login)) {
            throw TwoFactorCodeRejected::for($login->editorId);
        }

        LogInEditor::run($editor, LoginMethod::Password, $login->remember);

        return new LoginResult(LoginStatus::LoggedIn, $editor, LoginMethod::Password);
    }

    private function passes(Editor $editor, TwoFactorLogin $login): bool
    {
        if ($login->code !== null) {
            return VerifyTwoFactorCode::run($editor, $login->code);
        }

        return $login->recoveryCode !== null && UseRecoveryCode::run(new RecoveryCodeUse($editor, $login->recoveryCode, $login->userAgent));
    }
}
