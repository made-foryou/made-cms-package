<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Forms\Data\ConfirmationMail;

/**
 * The confirmation to a visitor that their message came in (design 19.4). It comes from the site, not from the CMS:
 * in the name of the site, without the brand and foot of Made CMS, in a view the site publishes and styles. A reply
 * goes to whoever the form mails to. It holds nothing the visitor typed.
 */
final class ConfirmationNotification extends Notification
{
    public function __construct(
        public readonly ConfirmationMail $mail,
        public readonly string $site,
        public readonly string $host,
        public readonly string $siteUrl,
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
        $form = $this->mail->formName;
        $sentAt = $this->mail->sentAt->setTimezone(config()->string('app.timezone'))->settings(['locale' => app()->getLocale()]);
        $page = $this->mail->pageUrl === null ? $this->host : (string) preg_replace('#^https?://(www\.)?#i', '', $this->mail->pageUrl);

        $message = (new MailMessage)
            ->from(config()->string('mail.from.address'), $this->site)
            ->subject((string) __('made-cms-package::mail.form_confirmation.subject', ['form' => $form]))
            ->view(
                ['html' => 'made-cms-package::mail.form-confirmation', 'text' => 'made-cms-package::mail.form-confirmation-text'],
                [
                    'site' => $this->site,
                    'host' => $this->host,
                    'siteUrl' => $this->siteUrl,
                    'form' => $form,
                    'intro' => (string) __('made-cms-package::mail.form_confirmation.intro', ['date' => $sentAt->translatedFormat('l j F Y'), 'form' => $form, 'page' => $page]),
                    'purpose' => $this->mail->purpose,
                ],
            );

        if ($this->mail->replyTo !== null) {
            $message->replyTo($this->mail->replyTo);
        }

        return $message;
    }
}
