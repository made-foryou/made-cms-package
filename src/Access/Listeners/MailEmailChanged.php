<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Listeners;

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Events\EditorEmailChanged;
use Made\CmsPackage\Access\Notifications\EmailChangedNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * Mails the old address, once the answer is sent, that the address changed, with "Dit was ik niet".
 */
final class MailEmailChanged
{
    public function handle(EditorEmailChanged $event): void
    {
        $change = $event->change;

        $notification = new EmailChangedNotification(
            previousEmail: $change->previous_email,
            email: $change->email,
            site: Site::name(),
            undoUrl: Site::url(route('made-cms-package.email.undo', ['token' => $event->undoToken], false)),
            changedAt: ($change->confirmed_at ?? now())->toImmutable(),
            undoExpiresAt: ($change->undo_expires_at ?? now())->toImmutable(),
            firstName: DescribeEditor::run($event->editor)->firstName,
            userAgent: $event->userAgent,
        );
        $notification->locale(Locale::launcher());

        $email = $change->previous_email;

        defer(static fn () => Notification::route('mail', $email)->notifyNow($notification), always: true);
    }
}
