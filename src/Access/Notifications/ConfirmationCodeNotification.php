<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Support\CodeHalves;
use Made\CmsPackage\Support\Device;
use Made\CmsPackage\Support\MailFrom;

/**
 * The code that confirms a logged-in editor is them. Sent synchronously, never queued: it carries the plain code.
 */
final class ConfirmationCodeNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly string $site,
        public readonly CarbonImmutable $requestedAt,
        public readonly CarbonImmutable $expiresAt,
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
        $halves = CodeHalves::of($this->code);

        return MailFrom::apply(new MailMessage)
            ->subject((string) __('made-cms-package::mail.confirmation_code.subject', ['code' => implode(' ', $halves)]))
            ->view(
                ['html' => 'made-cms-package::mail.confirmation-code', 'text' => 'made-cms-package::mail.confirmation-code-text'],
                [
                    'site' => $this->site,
                    'halves' => $halves,
                    'name' => $this->firstName,
                    'minutes' => config()->integer('made-cms-package.login_code.ttl_minutes'),
                    'requestedAt' => $this->requestedAt,
                    'expiresAt' => $this->expiresAt,
                    'device' => Device::describe($this->userAgent),
                    'helpUrl' => config('made-cms-package.mail.help_url'),
                ],
            );
    }
}
