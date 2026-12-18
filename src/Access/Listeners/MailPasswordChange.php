<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Listeners;

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Events\PasswordChanged;
use Made\CmsPackage\Access\Events\PasswordRemoved;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * Tells the editor by mail that the password was set, changed or removed (with two factor, when that went off too),
 * once the answer is sent.
 */
final class MailPasswordChange
{
    public function handle(PasswordChanged|PasswordRemoved $event): void
    {
        $editor = $event->editor;

        $notification = new AccountChangedNotification(
            change: $this->change($event),
            site: Site::name(),
            url: Site::url(route('made-cms-package.account', [], false)),
            changedAt: ($editor->password_changed_at ?? now())->toImmutable(),
            firstName: DescribeEditor::run($editor)->firstName,
            userAgent: $event->userAgent,
        );
        $notification->locale(Locale::launcher());

        $email = $editor->email;

        defer(static fn () => Notification::route('mail', $email)->notifyNow($notification), always: true);
    }

    private function change(PasswordChanged|PasswordRemoved $event): AccountChange
    {
        if ($event instanceof PasswordRemoved) {
            return $event->twoFactorOff ? AccountChange::PasswordAndTwoFactorRemoved : AccountChange::PasswordRemoved;
        }

        return $event->replaced ? AccountChange::PasswordChanged : AccountChange::PasswordSet;
    }
}
