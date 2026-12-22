<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Support\MailFrom;

/**
 * The test mail of made-cms:forms --test-mail to an address open forms mail to. It goes the way the mail of a
 * submission goes (the sender of the CMS, its brand and foot), so arriving says a submission arrives as well.
 */
final class TestMailNotification extends Notification
{
    /**
     * @param  list<string>  $forms  the names of the open forms that mail to the address
     */
    public function __construct(
        public readonly array $forms,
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
        $heading = (string) __('made-cms-package::mail.form_test.heading', ['host' => $this->host]);

        return MailFrom::apply(new MailMessage)
            ->subject((string) __('made-cms-package::mail.form_test.subject', ['host' => $this->host]))
            ->view(
                ['html' => 'made-cms-package::mail.form-test', 'text' => 'made-cms-package::mail.form-test-text'],
                [
                    'site' => $this->site,
                    'host' => $this->host,
                    'title' => $heading,
                    'preheader' => (string) __('made-cms-package::mail.form_test.preheader'),
                    'intro' => trans_choice('made-cms-package::mail.form_test.intro', count($this->forms)),
                    'forms' => $this->forms,
                    'helpUrl' => config('made-cms-package.mail.help_url'),
                ],
            );
    }
}
