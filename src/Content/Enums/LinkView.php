<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * How the screen Links lists the links of the site (design 9.3, 9.4).
 */
enum LinkView: string
{
    /** Every destination once, with the places that link there. */
    case Destinations = 'destinations';

    /** Every page, with the links on it. */
    case Pages = 'pages';
}
