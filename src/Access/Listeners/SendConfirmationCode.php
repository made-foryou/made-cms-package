<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Listeners;

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Events\ConfirmationCodeIssued;
use Made\CmsPackage\Access\Notifications\ConfirmationCodeNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * Mails the code that confirms an editor, once the answer is sent.
 */
final class SendConfirmationCode
{
    public function handle(ConfirmationCodeIssued $event): void
    {
        $issued = $event->issued;
        $code = $issued->confirmationCode;
        $editor = $code->editor;

        $notification = new ConfirmationCodeNotification(
            code: $issued->code,
            site: Site::name(),
            requestedAt: ($code->created_at ?? now())->toImmutable(),
            expiresAt: $code->expires_at,
            firstName: DescribeEditor::run($editor)->firstName,
            userAgent: $issued->userAgent,
        );
        $notification->locale(Locale::launcher());

        $email = $editor->email;

        defer(static fn () => Notification::route('mail', $email)->notifyNow($notification), always: true);
    }
}
