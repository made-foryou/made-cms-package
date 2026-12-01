<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Made\CmsPackage\Content\Data\RedirectDestination;
use Made\CmsPackage\Content\Data\RedirectTrace;

/**
 * Whether a redirect sends its visitors on, and else why not (the list of the screen Redirects, design 9.5 and 17.x).
 */
enum RedirectStanding: string
{
    /** It sends its visitors straight to where it points. */
    case Works = 'works';

    /** It sends them on through another redirect first: "Herstellen" points it at the end (FlattenRedirect). */
    case Chain = 'chain';

    /** It sends them round in a circle, so they never land. */
    case Loops = 'loops';

    /** A temporary redirect past its last day: the address is a dead door until an editor chooses. */
    case Expired = 'expired';

    /** It ends at a page that was never published, so visitors find a dead door until it is. */
    case Draft = 'draft';

    /** It ends at a page in the bin. */
    case InBin = 'in_bin';

    /** It ends at a page that is gone for good. */
    case Gone = 'gone';

    /** It ends at an address the check of the links found broken (CheckLinks): visitors do not get the page. */
    case Broken = 'broken';

    /**
     * The one rule for the standing of a redirect, in the order a visitor meets it: a redirect past its last day does
     * nothing (FindRedirect), a loop never lands, an end that does not open is a dead door (the rule of FindLinks: a
     * page while it is published, an address always), an address the check found broken does not land either, and
     * only then a chain. Whether an address works is what its last check found (LinkStanding): one never checked, or
     * one that refuses the check, counts as working.
     *
     * @param  bool  $active  whether it works today (RedirectBuilder::active())
     */
    public static function of(bool $active, RedirectTrace $trace, RedirectDestination $end): self
    {
        return match (true) {
            ! $active => self::Expired,
            $trace->loops => self::Loops,
            $end->inBin() => self::InBin,
            $end->gone() => self::Gone,
            ! $end->opens() => self::Draft,
            $end->broken() => self::Broken,
            $trace->hops !== [] => self::Chain,
            default => self::Works,
        };
    }

    public function sendsVisitors(): bool
    {
        return $this === self::Works || $this === self::Chain;
    }
}
