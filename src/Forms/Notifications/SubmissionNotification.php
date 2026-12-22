<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Forms\Data\SubmissionMail;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Support\MailFrom;

/**
 * The mail of a submission to whoever the form mails to (design 19.3): every answered field with its label, a long
 * text in a box of its own, and a reply that goes to the sender. It is the only place the submission stays, so it is
 * never queued: the CMS keeps the submission until this mail is out.
 */
final class SubmissionNotification extends Notification
{
    /**
     * The longest preview in the inbox.
     */
    private const int PREHEADER_MAX_LENGTH = 140;

    public function __construct(
        public readonly SubmissionMail $mail,
        public readonly string $site,
        public readonly string $host,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $sender = $this->mail->sender;
        $message = MailFrom::apply(new MailMessage)->subject($sender->name === null
            ? (string) __('made-cms-package::mail.form_submission.subject_unnamed', ['form' => $this->mail->formName])
            : (string) __('made-cms-package::mail.form_submission.subject', ['form' => $this->mail->formName, 'name' => $sender->name]));

        if ($sender->email !== null) {
            $message->replyTo($sender->email, $sender->name);
        }

        [$rows, $texts] = $this->answers();
        $heading = $sender->name === null
            ? (string) __('made-cms-package::mail.form_submission.heading_unnamed', ['form' => $this->mail->formName])
            : (string) __('made-cms-package::mail.form_submission.heading', ['form' => $this->mail->formName, 'name' => $sender->name]);
        $receivedAt = $this->mail->receivedAt->setTimezone(config()->string('app.timezone'))->settings(['locale' => app()->getLocale()]);

        return $message->view(
            ['html' => 'made-cms-package::mail.form-submission', 'text' => 'made-cms-package::mail.form-submission-text'],
            [
                'site' => $this->site,
                'host' => $this->host,
                'form' => $this->mail->formName,
                'title' => $heading,
                'preheader' => $this->preheader($texts) ?? $heading,
                'rows' => $rows,
                'texts' => $texts,
                'received' => (string) __('made-cms-package::mail.form_submission.moment', ['date' => $receivedAt->translatedFormat('l j F Y'), 'time' => $receivedAt->format('H:i')]),
                'pageUrl' => $this->mail->pageUrl,
                'replyTo' => $sender->email,
                'replyHref' => $sender->email === null ? null : self::mailto($sender->email),
                'replyName' => $sender->name ?? $sender->email,
                'helpUrl' => config('made-cms-package.mail.help_url'),
            ],
        );
    }

    /**
     * The answered fields as rows of a label and an answer, an e-mail address with its link, and the long texts apart.
     * A field left empty is left out.
     *
     * @return array{list<array{label: string, value: string, mailto: string|null}>, list<array{label: string, value: string}>}
     */
    private function answers(): array
    {
        $rows = [];
        $texts = [];

        foreach ($this->mail->fields as $field) {
            $value = $field->kind->rules()->text($field->answer, $field->settings);

            if ($value === null) {
                continue;
            }

            if ($field->kind === FieldKind::LongText) {
                $texts[] = ['label' => $field->label, 'value' => $value];

                continue;
            }

            $rows[] = ['label' => $field->label, 'value' => $value, 'mailto' => $field->kind === FieldKind::Email ? self::mailto($value) : null];
        }

        return [$rows, $texts];
    }

    /**
     * A link that writes to the address and nothing more: a valid address may hold a ? or an =, which would otherwise
     * add a copy to someone else or a text of the visitor's own to the mail.
     */
    private static function mailto(string $address): string
    {
        return 'mailto:'.str_replace('%40', '@', rawurlencode($address));
    }

    /**
     * The start of the first long text, as one line.
     *
     * @param  list<array{label: string, value: string}>  $texts
     */
    private function preheader(array $texts): ?string
    {
        $text = $texts === [] ? null : trim((string) preg_replace('/\s+/u', ' ', $texts[0]['value']));

        return $text === null || $text === '' ? null : mb_strimwidth($text, 0, self::PREHEADER_MAX_LENGTH, '…');
    }
}
