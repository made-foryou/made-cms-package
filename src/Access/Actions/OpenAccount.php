<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\AccountOverview;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;

final class OpenAccount
{
    use AsAction;

    /**
     * The facts of the page Je account. Two factor counts as on only once the app confirmed a code
     * (two_factor_confirmed_at), as at the login.
     */
    public function handle(Editor $editor): AccountOverview
    {
        $since = $editor->two_factor_confirmed_at;
        $hasPassword = $editor->password !== null && $editor->password !== '';

        return new AccountOverview(
            name: $editor->name,
            email: $editor->email,
            roles: Role::ordered($editor->roles->all()),
            hasPassword: $hasPassword,
            passwordChangedAt: $hasPassword ? $editor->password_changed_at : null,
            twoFactorSince: $since,
            recoveryCodesLeft: $since === null ? 0 : count($editor->two_factor_recovery_codes ?? []),
            recoveryCodes: config()->integer('made-cms-package.two_factor.recovery_codes'),
            theme: $editor->theme ?? Theme::System,
            emailLockedUntil: CheckEmailLock::run($editor),
        );
    }
}
