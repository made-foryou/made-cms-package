<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\EmailChange;

/**
 * A request for a new address with its plain code, which only travels in memory to the mail.
 */
final readonly class IssuedEmailChange
{
    public function __construct(
        public EmailChange $change,
        public string $code,
    ) {}
}
