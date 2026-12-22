<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * @extends Builder<FormSubmission>
 */
final class FormSubmissionBuilder extends Builder
{
    /**
     * The submissions whose mail may be sent now: their next attempt come, and no run mailing them.
     */
    public function due(CarbonImmutable $now): self
    {
        return $this->where('next_attempt_at', '<=', $now)->unclaimed($now);
    }

    /**
     * The submissions whose next attempt is still to come.
     */
    public function notDueYet(CarbonImmutable $now): self
    {
        return $this->where('next_attempt_at', '>', $now);
    }

    /**
     * The submissions no run is mailing.
     */
    public function unclaimed(CarbonImmutable $now): self
    {
        return $this->where(fn (self $query): self => $query->whereNull('claimed_until')->orWhere('claimed_until', '<', $now));
    }

    /**
     * The submissions a run is mailing now.
     */
    public function claimed(CarbonImmutable $now): self
    {
        return $this->where('claimed_until', '>=', $now);
    }

    /**
     * The submissions an editor may send now: due, or waiting for a next attempt, and no run mailing them.
     */
    public function mailableByHand(CarbonImmutable $now): self
    {
        return $this->where(fn (self $query): self => $query->where('attempts', '>', 0)->orWhere('next_attempt_at', '<=', $now))->unclaimed($now);
    }

    /**
     * The submissions whose next attempt is due since before a moment and never came, and no run mailing them.
     */
    public function overdue(CarbonImmutable $lateSince): self
    {
        return $this->where('next_attempt_at', '<', $lateSince)->unclaimed(CarbonImmutable::now());
    }

    /**
     * The submission whose attempt comes first, first.
     */
    public function longestWaitingFirst(): self
    {
        return $this->orderBy('next_attempt_at')->orderBy('id');
    }

    /**
     * The ids of these submissions, in their order.
     *
     * @return list<int>
     */
    public function ids(int $limit): array
    {
        return array_values(array_map(intval(...), $this->limit($limit)->pluck('id')->all()));
    }

    /**
     * The submissions that wait: mailing them failed at least once, or their first attempt is due since before a
     * moment and never came.
     */
    public function held(CarbonImmutable $lateSince): self
    {
        return $this->where(fn (self $query): self => $query->where('attempts', '>', 0)->orWhere('next_attempt_at', '<', $lateSince));
    }

    /**
     * The submissions that mailing failed for at least once.
     */
    public function tried(): self
    {
        return $this->where('attempts', '>', 0);
    }

    /**
     * The submissions tried before a moment, and not since.
     */
    public function lastTriedBefore(CarbonImmutable $moment): self
    {
        return $this->where('last_attempt_at', '<', $moment);
    }

    /**
     * The submissions that came in before a moment.
     */
    public function cameInBefore(CarbonImmutable $moment): self
    {
        return $this->where('created_at', '<', $moment);
    }

    /**
     * The submissions of one form.
     */
    public function ofForm(int $formId): self
    {
        return $this->where('form_id', $formId);
    }

    /**
     * The submission tried last first.
     */
    public function latestAttemptFirst(): self
    {
        return $this->orderByDesc('last_attempt_at')->orderByDesc('id');
    }

    /**
     * Per form, how many of these submissions there are, when the first came in and when the last was tried.
     *
     * @return array<int, array{count: int, oldest: CarbonImmutable, lastAttemptAt: CarbonImmutable|null}> by the id of the form
     */
    public function summaryPerForm(): array
    {
        $rows = $this->toBase()
            ->selectRaw('form_id, count(*) as submissions, min(created_at) as oldest, max(last_attempt_at) as last_attempt_at')
            ->groupBy('form_id')->orderBy('form_id')
            ->get();

        $summaries = [];

        foreach ($rows as $row) {
            $summaries[(int) $row->form_id] = [
                'count' => (int) $row->submissions,
                'oldest' => CarbonImmutable::parse((string) $row->oldest),
                'lastAttemptAt' => $row->last_attempt_at === null ? null : CarbonImmutable::parse((string) $row->last_attempt_at),
            ];
        }

        return $summaries;
    }

    /**
     * How many of these submissions each form has, by the id of the form.
     *
     * @return array<int, int>
     */
    public function countPerForm(): array
    {
        $counts = [];

        foreach ($this->toBase()->selectRaw('form_id, count(*) as submissions')->groupBy('form_id')->orderBy('form_id')->get() as $row) {
            $counts[(int) $row->form_id] = (int) $row->submissions;
        }

        return $counts;
    }
}
