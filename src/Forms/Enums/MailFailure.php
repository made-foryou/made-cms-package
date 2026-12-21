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
    /** The form has no address of its own and the site has no default address. */
    case NoAddress = 'no_address';

    /** The mail server answered, but would not take the mail. */
    case Refused = 'refused';

    /** The mail server could not be reached, or was too busy to take the mail. */
    case NoConnection = 'no_connection';

    /** Anything else went wrong. */
    case Other = 'other';

    /**
     * Why sending failed: a refusal of the mail server stays refused, a server that is busy or out of reach may take
     * the mail later.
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
