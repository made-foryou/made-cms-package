<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * Whether the mail of the site leaves it: the mailer it sends with and the address it sends from. Without an address
 * to send from, a mail fails; a mailer that writes to the log or keeps mail in memory sends nothing at all.
 */
final class SiteMail
{
    /**
     * The transports that never hand a mail to anyone.
     */
    private const array KEEPING = ['log', 'array'];

    /**
     * The transport of the default mailer (smtp, ses, log…); null when that mailer is not set up.
     */
    public static function transport(): ?string
    {
        $mailer = config('mail.default');
        $transport = is_string($mailer) ? config("mail.mailers.{$mailer}.transport") : null;

        return is_string($transport) && $transport !== '' ? $transport : null;
    }

    /**
     * Whether the default mailer hands a mail on, instead of writing it to the log or keeping it in memory.
     */
    public static function delivers(): bool
    {
        $transport = self::transport();

        return $transport !== null && ! in_array($transport, self::KEEPING, true);
    }

    /**
     * The address every mail of the site comes from (mail.from.address); null when there is none.
     */
    public static function fromAddress(): ?string
    {
        $address = config('mail.from.address');
        $address = is_string($address) ? trim($address) : '';

        return $address === '' ? null : $address;
    }
}
