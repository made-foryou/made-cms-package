<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

/**
 * How the CMS answered a form a visitor sent.
 */
enum FormReplyKind: string
{
    /** Taken: the visitor is thanked. */
    case Sent = 'sent';

    /** One or more fields refuse their answer. */
    case Refused = 'refused';

    /** The form closed while the visitor filled it in. */
    case Closed = 'closed';

    /** Too many posts from one network. */
    case Throttled = 'throttled';

    /** The page stood open so long that its token expired. */
    case Expired = 'expired';
}
