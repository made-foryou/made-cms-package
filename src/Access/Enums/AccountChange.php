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
}
