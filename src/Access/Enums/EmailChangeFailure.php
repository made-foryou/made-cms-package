<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * Why a change of an address was refused.
 */
enum EmailChangeFailure: string
{
    /** The address the editor has already. */
    case Same = 'same';

    /** The last change can still be undone: the address stays until its link expires. */
    case TooSoon = 'too_soon';

    /** No code that works in this browser, or not this one. */
    case Code = 'code';

    /** Somebody got the address while the code was on its way. */
    case Taken = 'taken';
}
