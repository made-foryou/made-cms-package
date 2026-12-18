<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Support\Device;
use Made\CmsPackage\Support\MailFrom;

/**
 * Tells an editor that how they log in changed: what, when and on which device, with what to do when it was not them.
 * It never says a password or a code.
 */
final class AccountChangedNotification extends Notification
{
    public function __construct(
        public readonly AccountChange $change,
        public readonly string $site,
        public readonly string $url,
        public readonly CarbonImmutable $changedAt,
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
            ->subject((string) __('made-cms-package::mail.account_changed.changes.'.$this->change->value.'.subject', ['site' => $this->site]))
            ->view(
                ['html' => 'made-cms-package::mail.account-changed', 'text' => 'made-cms-package::mail.account-changed-text'],
                [
                    'change' => $this->change->value,
                    'site' => $this->site,
                    'url' => $this->url,
                    'name' => $this->firstName,
                    'changedAt' => $this->changedAt,
                    'device' => Device::describe($this->userAgent),
                    'helpUrl' => config('made-cms-package.mail.help_url'),
                ],
            );
    }
}
