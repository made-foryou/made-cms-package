<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use RuntimeException;

/**
 * The link to undo a change of an address expired, was used already or never was one: the same answer for each.
 */
final class EmailUndoExpired extends RuntimeException
{
    public static function link(): self
    {
        return new self('The link to undo the change of the address expired or was used.');
    }
}
