<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * Mails the submissions of one form that wait, now instead of at their next attempt: the same round as the scheduled
 * one, so a submission another round is mailing is left alone and a mail server out of reach ends it.
 */
final class ResendHeldSubmissions
{
    use AsAction;

    /**
     * The most submissions it mails at once: an editor waits for the answer. The rest is due and goes with the next
     * scheduled round.
     */
    public const int LIMIT = 25;

    public function handle(int $formId): MailRound
    {
        $now = CarbonImmutable::now();

        // Only what is not due yet: a first attempt that is late keeps its moment, which says that it is late.
        FormSubmission::query()->ofForm($formId)->tried()->unclaimed($now)->notDueYet($now)->toBase()->update(['next_attempt_at' => $now]);

        return MailDueSubmissions::run($formId, self::LIMIT);
    }
}
