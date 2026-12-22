<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Forms\Enums\MailFailure;

/**
 * Mails submissions one after the other: the one loop of the scheduled round and of "Opnieuw sturen".
 */
final class MailSubmissions
{
    use AsAction;

    /**
     * @param  list<int>  $submissionIds
     * @param  bool  $byHand  whether an editor asked for it (MailSubmission)
     * @param  CarbonImmutable|null  $until  no mail starts after this moment; null for no limit
     */
    public function handle(array $submissionIds, bool $byHand = false, ?CarbonImmutable $until = null): MailRound
    {
        $mailed = 0;
        $failed = 0;

        foreach ($submissionIds as $submissionId) {
            if ($until !== null && CarbonImmutable::now()->greaterThanOrEqualTo($until)) {
                break;
            }

            $attempt = MailSubmission::run($submissionId, $byHand);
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
