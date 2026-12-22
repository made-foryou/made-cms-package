<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;
use Made\CmsPackage\Forms\Models\FormTally;

/**
 * The one place that counts what a visitor sends: one more in the row of the form, the day and what became of it. The
 * count stays when the submission itself goes, and says nothing of who sent it.
 */
final class TallySubmission
{
    use AsAction;

    public function handle(int $formId, SubmissionOutcome $outcome): void
    {
        $now = now()->toImmutable();
        $tally = ['form_id' => $formId, 'day' => $now->toDateString(), 'outcome' => $outcome->value];
        $add = static fn (): int => FormTally::query()->where($tally)->increment('count', 1, ['last_at' => $now]);

        // Add first and make the row only when it is not there. The other way round, two submissions at once would both
        // hold a shared lock on the row from the insert MySQL ignores, and wait for each other to add to it.
        if ($add() === 0) {
            FormTally::query()->insertOrIgnore([[...$tally, 'count' => 0]]);
            $add();
        }
    }
}
