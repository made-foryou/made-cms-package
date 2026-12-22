<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * Per form, the submissions that wait: what the screens of forms and the start page show, since a mail about a mail
 * that fails would fail as well. Besides those whose mail failed, a submission waits whose first attempt is late: then
 * the mail after the answer did not go and the scheduler does not run, which nothing else would show.
 */
final class ListHeldSubmissions
{
    use AsAction;

    /**
     * Two rounds of made-cms:forms:mail: an attempt later than this, without a round since, means the scheduler does
     * not run. Late alone does not: a round ends at a mail server out of reach, and the rest waits for the next.
     */
    public const int LATE_MINUTES = 10;

    /**
     * @return array<int, HeldSubmissions> by the id of the form
     */
    public function handle(): array
    {
        $lateSince = CarbonImmutable::now()->subMinutes(self::LATE_MINUTES);
        $overdue = MailDueSubmissions::ranSince($lateSince) ? [] : FormSubmission::query()->overdue($lateSince)->countPerForm();
        $held = [];

        foreach (FormSubmission::query()->held($lateSince)->summaryPerForm() as $formId => $summary) {
            $latest = FormSubmission::query()->ofForm($formId)->tried()->latestAttemptFirst()->first();

            $held[$formId] = new HeldSubmissions(
                $formId,
                $summary['count'],
                $summary['oldest'],
                $summary['lastAttemptAt'],
                $latest?->last_failure,
                isset($overdue[$formId]),
            );
        }

        return $held;
    }
}
