<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * Per form, the submissions that wait because mailing them failed: what the screens of forms and the start page show,
 * since a mail about a mail that fails would fail as well.
 */
final class ListHeldSubmissions
{
    use AsAction;

    /**
     * @return array<int, HeldSubmissions> by the id of the form
     */
    public function handle(): array
    {
        $held = [];

        foreach (FormSubmission::query()->held()->summaryPerForm() as $formId => $summary) {
            $latest = FormSubmission::query()->held()->ofForm($formId)->latestAttemptFirst()->first();

            $held[$formId] = new HeldSubmissions(
                $formId,
                $summary['count'],
                $summary['oldest'],
                $summary['lastAttemptAt'],
                $latest->last_failure ?? MailFailure::Other,
            );
        }

        return $held;
    }
}
