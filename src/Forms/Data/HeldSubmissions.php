<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Enums\MailFailure;

/**
 * The submissions of one form that wait because mailing them failed.
 */
final readonly class HeldSubmissions
{
    /**
     * @param  CarbonImmutable  $oldest  when the submission that waits longest came in
     * @param  MailFailure  $lastFailure  why the latest attempt failed
     */
    public function __construct(
        public int $formId,
        public int $count,
        public CarbonImmutable $oldest,
        public CarbonImmutable $lastAttemptAt,
        public MailFailure $lastFailure,
    ) {}
}
