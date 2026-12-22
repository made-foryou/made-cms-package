<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Who a mail of the CMS comes from: the address of the site (mail.from.address) under the name of the CMS, never an
 * address of MADE, which the mail server of a site may not send for; a mail of the site to a visitor goes under the
 * name of the site. Without an address the mailer of the site decides.
 */
final class MailFrom
{
    public static function apply(MailMessage $message): MailMessage
    {
        return self::named($message, config()->string('made-cms-package.mail.from_name', 'Made CMS'));
    }

    /**
     * The address of the site under another name, such as the name of the site for a mail of the site to a visitor.
     */
    public static function named(MailMessage $message, string $name): MailMessage
    {
        $address = config('mail.from.address');

        if (is_string($address) && $address !== '') {
            $message->from($address, $name);
        }

        return $message;
    }
}
