<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * What the screen Redirects lists (design 9.5: the filters in its head).
 */
enum RedirectFilter: string
{
    /** The dead doors, then every redirect. */
    case Doors = 'doors';

    /** Only the redirects that send their visitors on through another one. */
    case Chains = 'chains';

    /** Only the redirects that send nobody on (RedirectStanding::sendsVisitors()). */
    case Broken = 'broken';

    /** Every redirect, without the dead doors. */
    case Redirects = 'redirects';
}
