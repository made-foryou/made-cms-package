<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Listeners;

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\ListUpdateMails;
use Made\CmsPackage\Access\Events\SiteVersionNoted;
use Made\CmsPackage\Access\Notifications\SiteUpdatedNotification;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

use function Illuminate\Support\defer;

/**
 * Mails the owners about a version the site never ran, once the answer is sent or the command is done, so a slow mail
 * server never holds up a screen. Always, also after an answer that went wrong: the version is noted, so this is the
 * only moment. A mail that fails is reported and never stops the next. The button links to the address of the site,
 * never to the host a request came in on: the scheduler has no request.
 */
final class MailSiteUpdate
{
    public const string DEFERRED = 'made-cms:update-mail';

    public function handle(SiteVersionNoted $event): void
    {
        $version = $event->version;

        defer(static function () use ($version): void {
            $url = Site::url(route('made-cms-package.whats-new', [], false));

            foreach (ListUpdateMails::run($version) as $mail) {
                $notification = new SiteUpdatedNotification(mail: $mail, site: Site::name(), host: Site::host(), url: $url);
                $notification->locale(Locale::launcher());

                rescue(static fn () => Notification::route('mail', $mail->email)->notifyNow($notification));
            }
        }, self::DEFERRED, always: true);
    }
}
