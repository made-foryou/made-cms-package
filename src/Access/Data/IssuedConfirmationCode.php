<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\ConfirmationCode;

/**
 * A code that was just made, with the plain code for the mail: it is stored only as a hash.
 */
final readonly class IssuedConfirmationCode
{
    public function __construct(
        public ConfirmationCode $confirmationCode,
        public string $code,
        public ?string $userAgent,
    ) {}
}
