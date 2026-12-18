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
}
