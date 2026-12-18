<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Support\Device;
use Made\CmsPackage\Support\MailFrom;

/**
 * Tells the old address that the address of the account changed, with the link that puts it back. Sent synchronously,
 * never queued: the link carries the plain token.
 */
final class EmailChangedNotification extends Notification
{
    public function __construct(
        public readonly string $previousEmail,
        public readonly string $email,
        public readonly string $site,
        public readonly string $undoUrl,
        public readonly CarbonImmutable $changedAt,
        public readonly CarbonImmutable $undoExpiresAt,
        public readonly ?string $firstName,
        public readonly ?string $userAgent,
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
            ->subject((string) __('made-cms-package::mail.email_changed.subject', ['site' => $this->site]))
            ->view(
                ['html' => 'made-cms-package::mail.email-changed', 'text' => 'made-cms-package::mail.email-changed-text'],
                [
                    'site' => $this->site,
                    'previousEmail' => $this->previousEmail,
                    'email' => $this->email,
                    'undoUrl' => $this->undoUrl,
                    'name' => $this->firstName,
                    'changedAt' => $this->changedAt,
                    'undoExpiresAt' => $this->undoExpiresAt,
                    'hours' => config()->integer('made-cms-package.auth.email_undo_hours'),
                    'device' => Device::describe($this->userAgent),
                    'helpUrl' => config('made-cms-package.mail.help_url'),
                ],
            );
    }
}
