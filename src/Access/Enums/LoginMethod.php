<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * The ways an editor can log in: a code by mail (or its link), a passkey, or a password (with a code from the app when
 * two factor is on).
 */
enum LoginMethod: string
{
    case Code = 'code';
    case Passkey = 'passkey';
    case Password = 'password';
}
