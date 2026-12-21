<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\AnsweredField;
use Made\CmsPackage\Forms\Data\SubmissionMail;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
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
     * @return MailFailure|null why the mail failed; null when it went out or there was nothing to mail
     */
    public function handle(int $submissionId): ?MailFailure
    {
        $now = CarbonImmutable::now();

        if (! $this->claim($submissionId, $now)) {
            return null;
        }

        $submission = FormSubmission::query()->with('form')->find($submissionId);

        if ($submission === null) {
            return null;
        }

        $recipient = FindFormRecipient::run($submission->form);
        $failure = $recipient === null ? MailFailure::NoAddress : $this->send($submission, $recipient);

        if ($failure === null) {
            $submission->delete();
        } else {
            $this->postpone($submission, $recipient, $failure, $now);
        }

        return $failure;
    }

    /**
     * Takes the submission for this attempt, only while it is due; a write, so of two rounds at once only one gets it.
     */
    private function claim(int $submissionId, CarbonImmutable $now): bool
    {
        return FormSubmission::query()->whereKey($submissionId)->due($now)->toBase()
            ->update(['claimed_until' => $now->addMinutes(self::CLAIM_MINUTES)]) === 1;
    }

    private function send(FormSubmission $submission, string $recipient): ?MailFailure
    {
        $notification = new SubmissionNotification($this->mail($submission), Site::name(), Site::host());
        $notification->locale(Locale::launcher());

        try {
            Notification::route('mail', $recipient)->notifyNow($notification);
        } catch (Throwable $exception) {
            return $this->failureOf($exception);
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

    /**
     * A refusal of the mail server stays refused; a server that is busy or out of reach may take it later.
     */
    private function failureOf(Throwable $exception): MailFailure
    {
        return match (true) {
            $exception instanceof UnexpectedResponseException && $exception->getCode() >= 500 => MailFailure::Refused,
            $exception instanceof TransportExceptionInterface => MailFailure::NoConnection,
            default => MailFailure::Other,
        };
    }

    private function postpone(FormSubmission $submission, ?string $recipient, MailFailure $failure, CarbonImmutable $now): void
    {
        $attempt = $submission->attempts + 1;
        $nextAttemptAt = $now->addMinutes(self::RETRY_AFTER_MINUTES[$attempt] ?? self::RETRY_EVERY_MINUTES);

        $submission->update([
            'attempts' => $attempt,
            'last_attempt_at' => $now,
            'last_failure' => $failure,
            'mailed_to' => $recipient,
            'next_attempt_at' => $nextAttemptAt,
            'claimed_until' => null,
        ]);

        // Ids and the reason only: never an answer or an address, which the message of a mail server may hold.
        Log::warning('Made CMS could not mail a submission of a form; it tries again later.', [
            'form' => $submission->form_id,
            'submission' => $submission->id,
            'attempt' => $attempt,
            'reason' => $failure->value,
            'next_attempt_at' => $nextAttemptAt->toIso8601String(),
        ]);
    }
}
