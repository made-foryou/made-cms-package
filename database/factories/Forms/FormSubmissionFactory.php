<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Forms;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

/**
 * A submission of a form of its own that just came in from /contact: its mail is due and nobody tried it yet.
 *
 * @extends Factory<FormSubmission>
 */
final class FormSubmissionFactory extends Factory
{
    protected $model = FormSubmission::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'form_id' => Form::factory(),
            'answers' => ['naam' => 'R. Bakker'],
            'sent_from' => '/contact',
            'next_attempt_at' => now()->toImmutable(),
        ];
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    public function withAnswers(array $answers): self
    {
        return $this->state(fn (): array => ['answers' => $answers]);
    }

    /**
     * Mailing it failed once, just now, for this reason; it may be tried again in five minutes.
     */
    public function failed(MailFailure $failure, int $attempts = 1): self
    {
        return $this->state(fn (): array => [
            'attempts' => $attempts,
            'last_attempt_at' => now()->toImmutable(),
            'last_failure' => $failure,
            'mailed_to' => $failure === MailFailure::NoAddress ? null : 'info@example.org',
            'next_attempt_at' => now()->toImmutable()->addMinutes(5),
        ]);
    }
}
