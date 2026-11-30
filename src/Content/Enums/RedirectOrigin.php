<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * How a redirect came about. Every redirect but one made by hand is a former address of the site, which the proposals
 * for a dead door read.
 */
enum RedirectOrigin: string
{
    /** An editor made it. */
    case Manual = 'manual';

    /** A published page moved or got another address. */
    case Moved = 'moved';

    /** A page was removed and the editor said where its visitors go. */
    case Deleted = 'deleted';

    /** An address of the former site, from the import of the scan. */
    case Imported = 'imported';
}
