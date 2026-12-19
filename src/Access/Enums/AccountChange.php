<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * A change of how an editor logs in, which the editor hears about by mail (AccountChangedNotification).
 */
enum AccountChange: string
{
    case PasswordSet = 'password_set';
    case PasswordChanged = 'password_changed';
    case PasswordRemoved = 'password_removed';
    case PasswordAndTwoFactorRemoved = 'password_and_two_factor_removed';
    case TwoFactorEnabled = 'two_factor_enabled';
    case TwoFactorDisabled = 'two_factor_disabled';
    case RecoveryCodesRegenerated = 'recovery_codes_regenerated';
    case RecoveryCodeUsed = 'recovery_code_used';
    case EmailChangeUndone = 'email_change_undone';
    case PasskeyAdded = 'passkey_added';
    case PasskeyRemoved = 'passkey_removed';
}
