<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * One round of made-cms:forms:mail: mails the submissions whose next attempt has come, the longest waiting first.
 */
final class MailDueSubmissions
{
    use AsAction;

    /**
     * The most submissions one round mails, so a round ends well before the next one starts.
     */
    public const int ROUND_LIMIT = 100;

    public function handle(): MailRound
    {
        $due = FormSubmission::query()->due(CarbonImmutable::now())
            ->orderBy('next_attempt_at')->orderBy('id')
            ->limit(self::ROUND_LIMIT)
            ->pluck('id');

        $mailed = 0;
        $failed = 0;

        foreach ($due as $submissionId) {
            $attempt = MailSubmission::run($submissionId);
            $mailed += $attempt->sent ? 1 : 0;

            if ($attempt->failure === null) {
                continue;
            }

            $failed++;

            // A mail server out of reach fails every next mail too: each would only wait for its timeout.
            if ($attempt->failure === MailFailure::NoConnection) {
                return new MailRound($mailed, $failed, stopped: true);
            }
        }

        return new MailRound($mailed, $failed, stopped: false);
    }
}
