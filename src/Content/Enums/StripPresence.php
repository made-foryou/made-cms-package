<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Whether a visitor finds a strip on its page (LocateStrip), as far as the strip goes: the page itself is judged apart.
 */
enum StripPresence: string
{
    /** The published version shows it. */
    case Shown = 'shown';

    /** Only the working copy shows it: it comes once the page is published. */
    case Draft = 'draft';

    /** The working copy holds it hidden. */
    case Hidden = 'hidden';

    /** The working copy no longer holds it, or its type left the catalogue. */
    case Gone = 'gone';
}
