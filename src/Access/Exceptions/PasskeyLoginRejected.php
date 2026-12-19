<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use RuntimeException;

/**
 * One refusal for every passkey that does not log in, so it never tells whether an address has an account.
 */
final class PasskeyLoginRejected extends RuntimeException
{
    public static function for(string $email): self
    {
        return new self("No passkey logged in [{$email}].");
    }
}
