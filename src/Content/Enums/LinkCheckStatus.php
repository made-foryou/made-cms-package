<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * What the check of an address found, as RecordLinkCheck stores it (`cms_links.check_status`).
 */
enum LinkCheckStatus: string
{
    /** A visitor gets the page. */
    case Works = 'works';

    /** A visitor does not get the page, for long enough to count (RecordLinkCheck). */
    case Broken = 'broken';

    /** The site refuses the check (a password, no entry, too many requests), or the address may not be asked. */
    case CannotCheck = 'cannot_check';
}
