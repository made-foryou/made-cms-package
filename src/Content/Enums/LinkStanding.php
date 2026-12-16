<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Made\CmsPackage\Content\Actions\LocateStrip;
use Made\CmsPackage\Content\Models\Link;

/**
 * Whether a visitor reaches the destination of a link, and else why not: the one rule the attention point, the screen
 * Redirects and later the screen Links (#82) and the card of a page (#96) read. A page is judged as it is now (the rule
 * of FindLinks: while it is published), so one moved to the bin is broken at once; an address as its last check left
 * it (RecordLinkCheck); a file while it is in the library; an email and a phone number always work, as LinkTarget
 * refuses one in another form.
 */
enum LinkStanding: string
{
    /** A visitor gets there. */
    case Works = 'works';

    /** An address the check did not ask yet. */
    case Unchecked = 'unchecked';

    /** An address whose site refuses the check, or that may not be asked: a visitor may get there. */
    case CannotCheck = 'cannot_check';

    /** A page that was never published: the site leaves the link out until it is, and then shows it by itself. */
    case Draft = 'draft';

    /** An address a visitor does not get. */
    case Broken = 'broken';

    /** A page in the bin: the link stays away until an editor acts. */
    case InBin = 'in_bin';

    /** A page removed for good, a strip that left its page, or a file that left the library. */
    case Gone = 'gone';

    /** A strip its page holds hidden: the link stays away until an editor shows the strip again. */
    case Hidden = 'hidden';

    /**
     * @param  PageStatus|null  $page  the status of the page of a page or strip destination, null when it is gone for good
     * @param  bool  $inBin  whether that page is in the bin
     * @param  bool  $fileGone  whether the file of a file destination left the library
     * @param  StripPresence|null  $strip  whether a visitor finds the strip of a strip destination on its page (LocateStrip)
     */
    public static function of(LinkKind $kind, ?LinkCheckStatus $check, ?PageStatus $page = null, bool $inBin = false, bool $fileGone = false, ?StripPresence $strip = null): self
    {
        return match ($kind) {
            LinkKind::Page => self::ofPage($page, $inBin),
            LinkKind::Strip => match (self::ofPage($page, $inBin)) {
                self::Works => match ($strip) {
                    StripPresence::Shown => self::Works,
                    StripPresence::Draft => self::Draft,
                    StripPresence::Hidden => self::Hidden,
                    StripPresence::Gone, null => self::Gone,
                },
                default => self::ofPage($page, $inBin),
            },
            LinkKind::Address => match ($check) {
                null => self::Unchecked,
                LinkCheckStatus::Works => self::Works,
                LinkCheckStatus::Broken => self::Broken,
                LinkCheckStatus::CannotCheck => self::CannotCheck,
            },
            LinkKind::Email, LinkKind::Phone => self::Works,
            LinkKind::File => $fileGone ? self::Gone : self::Works,
        };
    }

    /**
     * The standing of a destination loaded with its page, also one in the bin (LinkUsageBuilder::withDestinations());
     * loaded without the bin, a page there reads as gone, which is broken all the same.
     */
    public static function ofLink(Link $link): self
    {
        $strip = $link->kind === LinkKind::Strip && $link->page !== null && $link->strip_id !== null
            ? LocateStrip::run($link->page, $link->strip_id)
            : null;

        return self::of($link->kind, $link->check_status, $link->page?->status, $link->page?->trashed() ?? false, $link->media_id === null, $strip);
    }

    /**
     * Whether a visitor misses it and nothing brings it back by itself: what the attention point and the counts of
     * broken links count. A draft comes back once its page is published.
     */
    public function isBroken(): bool
    {
        return in_array($this, [self::Broken, self::InBin, self::Gone, self::Hidden], true);
    }

    private static function ofPage(?PageStatus $page, bool $inBin): self
    {
        return match (true) {
            $inBin => self::InBin,
            $page === null => self::Gone,
            $page !== PageStatus::Published => self::Draft,
            default => self::Works,
        };
    }
}
