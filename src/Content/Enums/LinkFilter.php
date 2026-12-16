<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * What the screen Links lists: the destinations themselves, or the pages that link to one. A broken destination counts
 * under broken and under where it goes.
 */
enum LinkFilter: string
{
    /** The destinations a visitor misses (LinkStanding::isBroken()). */
    case Broken = 'broken';

    /** The addresses on another site. */
    case External = 'external';

    /** The pages, strips and addresses of the site itself. */
    case Internal = 'internal';

    /** Every destination, also a file, an email and a phone number. */
    case All = 'all';

    public function holds(LinkScope $scope, LinkStanding $standing): bool
    {
        return match ($this) {
            self::Broken => $standing->isBroken(),
            self::External => $scope === LinkScope::Elsewhere,
            self::Internal => $scope === LinkScope::Site,
            self::All => true,
        };
    }
}
