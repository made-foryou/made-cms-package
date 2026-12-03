<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Access\Data\UpdateMail;
use Made\CmsPackage\Support\MailFrom;

/**
 * The mail to an owner after an update (design 1.11–1.13): the site runs a new version, with what is new in it and a
 * button to the page of Wat is er nieuw. What is fixed stays on that page. It holds no secret, but it is never queued
 * either, like every notification of the CMS: the listener sends it once the answer or the command is done.
 */
final class SiteUpdatedNotification extends Notification
{
    public function __construct(
        public readonly UpdateMail $mail,
        public readonly string $site,
        public readonly string $host,
        public readonly string $url,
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
        return MailFrom::apply(new MailMessage)
            ->subject((string) __('made-cms-package::mail.update.subject', ['site' => $this->site, 'version' => $this->mail->version]))
            ->view(
                ['html' => 'made-cms-package::mail.site-updated', 'text' => 'made-cms-package::mail.site-updated-text'],
                [
                    'site' => $this->site,
                    'host' => $this->host,
                    'url' => $this->url,
                    'name' => $this->mail->firstName,
                    'version' => $this->mail->version,
                    'note' => $this->mail->news,
                    'preheader' => $this->mail->news->announcementOrLead(),
                    'helpUrl' => config('made-cms-package.mail.help_url'),
                ],
            );
    }
}
