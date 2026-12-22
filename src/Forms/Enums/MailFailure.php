<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Throwable;

/**
 * Why the mail of a submission did not get out, in words of the CMS's own: the message of the mailer may hold an
 * address or a password, so it is never kept.
 */
enum MailFailure: string
{
    /** The form has no address of its own and the site has no default address mail can go to. */
    case NoAddress = 'no_address';

    /** The mail server answered, but turned this mail down for good. */
    case Refused = 'refused';

    /**
     * The mail server could not be reached, was busy, asked to slow down or refused the login, or a mail service
     * failed: whatever the next mail would run into as well, so a round stops.
     */
    case NoConnection = 'no_connection';

    /** Anything else went wrong. */
    case Other = 'other';

    /**
     * Why sending failed. Only an answer of 5xx from the mail server to this mail counts as refused; when in doubt it
     * is no connection, which stops a round: going on would log in again for every mail, and a mail server blocks an
     * account or a server that keeps failing to log in.
     */
    public static function of(Throwable $exception): self
    {
        return match (true) {
            $exception instanceof UnexpectedResponseException && $exception->getCode() >= 500 => self::Refused,
            $exception instanceof TransportExceptionInterface => self::NoConnection,
            default => self::Other,
        };
    }
}
