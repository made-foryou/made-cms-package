<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * The address typed in the launcher, the options this browser got for logging in with a passkey, and what the browser
 * answered to them.
 */
final readonly class PasskeyLogin
{
    public function __construct(
        public string $email,
        public string $options,
        public string $answer,
    ) {}
}
