<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * How a search engine is to treat a link, written in its rel: not followed, paid for, or placed by visitors.
 */
enum LinkRel: string
{
    case Nofollow = 'nofollow';
    case Sponsored = 'sponsored';
    case Ugc = 'ugc';
}
