<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Support\CodeHalves;
use Made\CmsPackage\Support\MailFrom;

/**
 * The code that proves a new address belongs to the editor who typed it. Until that code is typed it may be anyone's
 * address, so the mail says nothing of the editor: no name, no old address, no device. Sent synchronously, never
 * queued: it carries the plain code.
 */
final class EmailChangeCodeNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly string $email,
        public readonly string $site,
        public readonly CarbonImmutable $requestedAt,
        public readonly CarbonImmutable $expiresAt,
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
        $halves = CodeHalves::of($this->code);

        return MailFrom::apply(new MailMessage)
            ->subject((string) __('made-cms-package::mail.email_change_code.subject', ['code' => implode(' ', $halves)]))
            ->view(
                ['html' => 'made-cms-package::mail.email-change-code', 'text' => 'made-cms-package::mail.email-change-code-text'],
                [
                    'site' => $this->site,
                    'email' => $this->email,
                    'halves' => $halves,
                    'minutes' => config()->integer('made-cms-package.login_code.ttl_minutes'),
                    'requestedAt' => $this->requestedAt,
                    'expiresAt' => $this->expiresAt,
                    'helpUrl' => config('made-cms-package.mail.help_url'),
                ],
            );
    }
}
