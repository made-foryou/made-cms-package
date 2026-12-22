<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * The one rule for an e-mail address mail can go to.
 */
final class MailAddress
{
    /**
     * The longest address mail is delivered to.
     */
    public const int MAX_LENGTH = 254;

    public static function isValid(string $address): bool
    {
        return mb_strlen($address) <= self::MAX_LENGTH && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }
}
