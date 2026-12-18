<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * What a new password has to meet (CheckPassword): long enough, short enough for the hash, not the name or e-mail
 * address of the editor and not in a known breach. No rules for digits or other characters.
 */
enum PasswordRequirement: string
{
    case MinimumLength = 'minimum_length';
    case MaximumLength = 'maximum_length';
    case NotNameOrEmail = 'not_name_or_email';
    case NotBreached = 'not_breached';
}
