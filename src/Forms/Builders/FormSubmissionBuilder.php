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
     * The submissions whose mail may be sent now: not mailed yet, their next attempt come, and no run mailing them.
     */
    public function due(CarbonImmutable $now): self
    {
        return $this->whereNull('mailed_at')
            ->where('next_attempt_at', '<=', $now)
            ->where(fn (self $query): self => $query->whereNull('claimed_until')->orWhere('claimed_until', '<', $now));
    }

    /**
     * The submissions held back because mailing them failed at least once.
     */
    public function held(): self
    {
        return $this->whereNull('mailed_at')->where('attempts', '>', 0);
    }

    /**
     * The submissions not mailed that came in before a moment.
     */
    public function unmailedSince(CarbonImmutable $moment): self
    {
        return $this->whereNull('mailed_at')->where('created_at', '<', $moment);
    }

    /**
     * The submissions of one form.
     */
    public function ofForm(int $formId): self
    {
        return $this->where('form_id', $formId);
    }
}
