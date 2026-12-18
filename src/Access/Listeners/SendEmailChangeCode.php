<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Listeners;

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Events\EmailChangeRequested;
use Made\CmsPackage\Access\Notifications\EmailChangeCodeNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * Mails the code for a new address to that address, once the answer is sent.
 */
final class SendEmailChangeCode
{
    public function handle(EmailChangeRequested $event): void
    {
        $change = $event->issued->change;

        $notification = new EmailChangeCodeNotification(
            code: $event->issued->code,
            email: $change->email,
            site: Site::name(),
            requestedAt: ($change->created_at ?? now())->toImmutable(),
            expiresAt: $change->expires_at,
        );
        $notification->locale(Locale::launcher());

        $email = $change->email;

        defer(static fn () => Notification::route('mail', $email)->notifyNow($notification), always: true);
    }
}
