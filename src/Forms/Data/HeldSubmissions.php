<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Enums\MailFailure;

/**
 * The submissions of one form that wait: mailing them failed, or it never came while it was due (the scheduler does not
 * run).
 */
final readonly class HeldSubmissions
{
    /**
     * @param  CarbonImmutable  $oldest  when the submission that waits longest came in
     * @param  CarbonImmutable|null  $lastAttemptAt  when mailing one was tried last; null when none was ever tried
     * @param  MailFailure|null  $lastFailure  why the latest attempt failed; null when none was ever tried
     * @param  bool  $schedulerStopped  whether an attempt is late and made-cms:forms:mail did not run either, so nothing
     *                                  tries again by itself
     */
    public function __construct(
        public int $formId,
        public int $count,
        public CarbonImmutable $oldest,
        public ?CarbonImmutable $lastAttemptAt,
        public ?MailFailure $lastFailure,
        public bool $schedulerStopped,
    ) {}
}
