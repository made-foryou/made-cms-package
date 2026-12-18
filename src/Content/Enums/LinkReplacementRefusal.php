<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Why the places of a destination cannot go to another (ReplaceLink).
 */
enum LinkReplacementRefusal: string
{
    /** It is the destination the places have already. */
    case Same = 'same';

    /** An anchor without its page: it would point at another strip on every page. */
    case Anchor = 'anchor';

    /** A page or strip that is not published yet. */
    case Draft = 'draft';

    /** A page in the bin. */
    case InBin = 'in_bin';

    /** A strip its page holds hidden. */
    case Hidden = 'hidden';

    /** A page removed for good, a strip its page does not hold, or a file that is no document of the library. */
    case Gone = 'gone';

    /** An address whose redirects lead back to where they started. */
    case Loop = 'loop';

    /**
     * The refusal of a destination with this standing, or null when a visitor reaches it, or may: an address is never
     * refused for what a check found, it is asked again right after.
     */
    public static function of(LinkStanding $standing): ?self
    {
        return match ($standing) {
            LinkStanding::Draft => self::Draft,
            LinkStanding::InBin => self::InBin,
            LinkStanding::Hidden => self::Hidden,
            LinkStanding::Gone => self::Gone,
            default => null,
        };
    }
}
