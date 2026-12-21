<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Enums;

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

    /** The mail server could not be reached. */
    case NoConnection = 'no_connection';

    /** Anything else went wrong. */
    case Other = 'other';
}
