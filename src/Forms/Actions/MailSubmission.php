<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\AnsweredField;
use Made\CmsPackage\Forms\Data\MailAttempt;
use Made\CmsPackage\Forms\Data\SubmissionMail;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;
use Made\CmsPackage\Support\Site;
use Throwable;

/**
 * The one place that mails a submission to whoever the form mails to. Once the mail is out the CMS keeps nothing of
 * it; while it fails, the submission stays and the next attempt waits a little longer.
 */
final class MailSubmission
{
    use AsAction;

    /**
     * How long one attempt holds a submission, so two rounds never mail it twice. A round that stops halfway lets go
     * of it after this.
     */
    public const int CLAIM_MINUTES = 10;

    /**
     * The minutes before the next attempt after the first and the second failure.
     */
    public const array RETRY_AFTER_MINUTES = [1 => 5, 2 => 60];

    /**
     * The minutes before every next attempt after that, until the submission goes after its days.
     */
    public const int RETRY_EVERY_MINUTES = 360;

    /**
     * Mails the submission when it is due and no other round has it.
     *
     * @param  bool  $byHand  an editor asked for it: it need not be due, and a failure does not put off the next
     *                        scheduled attempt
     */
    public function handle(int $submissionId, bool $byHand = false): MailAttempt
    {
        $now = CarbonImmutable::now();

        if (! $this->claim($submissionId, $byHand, $now)) {
            return new MailAttempt(sent: false);
        }

        $submission = FormSubmission::query()->with('form')->find($submissionId);

        if ($submission === null) {
            return new MailAttempt(sent: false);
        }

        $recipient = FindFormRecipient::run($submission->form);
        $exception = $recipient === null ? null : $this->send($submission, $recipient);

        if ($recipient !== null && $exception === null) {
            $submission->delete();

            return new MailAttempt(sent: true);
        }

        $failure = $exception === null ? MailFailure::NoAddress : MailFailure::of($exception);
        $this->postpone($submission, $failure, $exception, $byHand, $now);

        return new MailAttempt(sent: false, failure: $failure);
    }

    /**
     * Takes the submission for this attempt, only while it may be mailed; a write, so of two rounds at once only one gets it.
     */
    private function claim(int $submissionId, bool $byHand, CarbonImmutable $now): bool
    {
        $submission = FormSubmission::query()->whereKey($submissionId);

        return ($byHand ? $submission->mailableByHand($now) : $submission->due($now))->toBase()
            ->update(['claimed_until' => $now->addMinutes(self::CLAIM_MINUTES)]) === 1;
    }

    /**
     * Makes the mail inside the try as well: a row it cannot read must go back in line like any failure, or it would
     * stay first in every round and hold up the rest.
     */
    private function send(FormSubmission $submission, string $recipient): ?Throwable
    {
        try {
            NotifyRecipient::run($recipient, new SubmissionNotification($this->mail($submission), Site::name(), Site::host()));
        } catch (Throwable $exception) {
            return $exception;
        }

        return null;
    }

    private function mail(FormSubmission $submission): SubmissionMail
    {
        $form = $submission->form;
        $answers = $submission->answers;
        $fields = [];

        // Every field the submission holds an answer to, also one the form removed since: the mail names it still.
        foreach (FormField::query()->ofForm($form->id)->inOrder()->get() as $field) {
            if (array_key_exists($field->key, $answers)) {
                $fields[] = new AnsweredField($field->label, $field->kind, $field->settings, $answers[$field->key]);
            }
        }

        return new SubmissionMail(
            formName: $form->name,
            fields: $fields,
            sender: DescribeSender::run($form, $answers),
            receivedAt: $submission->created_at ?? CarbonImmutable::now(),
            pageUrl: $submission->sent_from === null ? null : Site::url($submission->sent_from),
        );
    }

    private function postpone(FormSubmission $submission, MailFailure $failure, ?Throwable $exception, bool $byHand, CarbonImmutable $now): void
    {
        // An attempt by hand is one more, never one instead: it stays out of the schedule, or every click would make the
        // submission wait longer. Only a first attempt starts the schedule, whoever makes it.
        if ($byHand && $submission->attempts > 0) {
            $attempt = $submission->attempts;
            $nextAttemptAt = $submission->next_attempt_at?->greaterThan($now) === true ? $submission->next_attempt_at : $now->addMinutes(self::RETRY_AFTER_MINUTES[1]);
        } else {
            $attempt = $submission->attempts + 1;
            $nextAttemptAt = $now->addMinutes(self::RETRY_AFTER_MINUTES[$attempt] ?? self::RETRY_EVERY_MINUTES);
        }

        $submission->update([
            'attempts' => $attempt,
            'last_attempt_at' => $now,
            'last_failure' => $failure,
            'next_attempt_at' => $nextAttemptAt,
            'claimed_until' => null,
        ]);

        // Ids, the reason and the class and code of the failure only: never its message, which may hold an answer or
        // an address.
        Log::warning('Made CMS could not mail a submission of a form; it tries again later.', [
            'form' => $submission->form_id,
            'submission' => $submission->id,
            'attempt' => $attempt,
            'reason' => $failure->value,
            'exception' => $exception === null ? null : $exception::class,
            'code' => $exception?->getCode(),
            'next_attempt_at' => $nextAttemptAt->toIso8601String(),
        ]);
    }
}
