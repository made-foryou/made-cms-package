<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * What did not hold when an editor tried to confirm it is them: the password, the code from the app (or the recovery
 * code) next to it, or the code from the mail.
 */
enum ConfirmationFailure: string
{
    case Password = 'password';
    case TwoFactor = 'two_factor';
    case Code = 'code';
}
