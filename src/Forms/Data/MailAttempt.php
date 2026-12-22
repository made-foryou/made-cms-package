<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\MailFailure;

/**
 * How one attempt to mail a submission went: sent, failed with a reason, or neither when it was not due or another
 * round had it.
 */
final readonly class MailAttempt
{
    public function __construct(
        public bool $sent,
        public ?MailFailure $failure = null,
    ) {}
}
