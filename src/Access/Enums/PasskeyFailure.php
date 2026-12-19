<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * Why a passkey was not added, renamed or removed.
 */
enum PasskeyFailure: string
{
    /** No browser can make a passkey for the address of the site: not over https, or an ip address. */
    case Unsupported = 'unsupported';

    /** The answer of the browser is no passkey made for the options of this editor. */
    case Invalid = 'invalid';

    /** The passkey is stored already. */
    case Exists = 'exists';

    /** The editor has as many passkeys as one may have. */
    case TooMany = 'too_many';

    /** No passkey of this editor. */
    case Unknown = 'unknown';
}
