<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;
use Made\CmsPackage\Forms\Models\FormTally;

/**
 * @extends Builder<FormTally>
 */
final class FormTallyBuilder extends Builder
{
    /**
     * The counts of what the forms took.
     */
    public function received(): self
    {
        return $this->where('outcome', SubmissionOutcome::Received->value);
    }

    /**
     * The counts of a day and of every day after it.
     */
    public function since(CarbonImmutable $day): self
    {
        return $this->where('day', '>=', $day->toDateString());
    }

    /**
     * How many submissions these counts hold together.
     */
    public function total(): int
    {
        return (int) $this->toBase()->sum('count');
    }

    /**
     * Per form, how many submissions these counts hold and when the last came in.
     *
     * @return array<int, array{count: int, lastAt: CarbonImmutable|null}> by the id of the form
     */
    public function summaryPerForm(): array
    {
        $summaries = [];

        foreach ($this->toBase()->selectRaw('form_id, sum(count) as submissions, max(last_at) as last_at')->groupBy('form_id')->orderBy('form_id')->get() as $row) {
            $summaries[(int) $row->form_id] = [
                'count' => (int) $row->submissions,
                'lastAt' => $row->last_at === null ? null : CarbonImmutable::parse((string) $row->last_at),
            ];
        }

        return $summaries;
    }
}
