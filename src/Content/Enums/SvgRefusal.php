<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Why the library does not take an svg (CheckSvg). The value is the key of its message under media.errors.
 */
enum SvgRefusal: string
{
    /** Not in UTF-8, the one encoding the check and a browser read alike. */
    case Encoding = 'svg_encoding';

    /** It does more than draw: a script, an event attribute, html, an entity, a reference or style from elsewhere. */
    case Unsafe = 'svg_unsafe';

    /** No svg the check can read. */
    case Unreadable = 'unreadable';
}
