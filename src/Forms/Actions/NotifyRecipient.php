<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Support\Locale;

/**
 * The one way a mail goes to whoever a form mails to: at once, in the language of the CMS. The mail of a submission and
 * the test mail both go this way, so a test mail that arrives proves a submission would. Whatever fails, is thrown.
 */
final class NotifyRecipient
{
    use AsAction;

    public function handle(string $address, Notification $notification): void
    {
        Notifications::route('mail', $address)->notifyNow($notification->locale(Locale::launcher()));
    }
}
