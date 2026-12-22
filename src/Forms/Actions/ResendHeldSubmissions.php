<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\ResendResult;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * Mails the submissions of one form that wait, now instead of at their next attempt. A submission another round is
 * mailing is left alone, a mail server out of reach ends it, and a failure never puts off the next scheduled attempt.
 */
final class ResendHeldSubmissions
{
    use AsAction;

    /**
     * The most submissions it mails at once, and the seconds after which it starts no other mail: an editor waits for
     * the answer, and a request the server breaks off between a mail and its submission would mail that one twice.
     */
    public const int LIMIT = 25;

    public const int SECONDS = 15;

    public function handle(int $formId): ResendResult
    {
        // Whole seconds, as the database keeps the moment of an attempt.
        $start = CarbonImmutable::now()->startOfSecond();
        $waiting = FormSubmission::query()->ofForm($formId)->mailableByHand($start)->longestWaitingFirst()->ids(self::LIMIT);
        $round = MailSubmissions::run($waiting, byHand: true, until: $start->addSeconds(self::SECONDS));

        // The mail server takes mail: what this click did not get to goes with the next scheduled round.
        if ($round->mailed > 0 && ! $round->stopped) {
            FormSubmission::query()->ofForm($formId)->lastTriedBefore($start)->unclaimed($start)->notDueYet($start)
                ->toBase()->update(['next_attempt_at' => $start]);
        }

        return new ResendResult(
            $round->mailed,
            $round->failed,
            busy: $round->mailed + $round->failed === 0 && FormSubmission::query()->ofForm($formId)->claimed($start)->exists(),
        );
    }
}
