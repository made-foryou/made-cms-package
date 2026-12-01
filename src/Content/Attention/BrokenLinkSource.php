<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Attention;

use Made\CmsPackage\Content\Actions\ListEditableStrips;
use Made\CmsPackage\Content\Actions\ListWorkingCopyLinks;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

/**
 * A page whose working copy links where a visitor does not get (LinkStanding::isBroken()): an address the check found
 * broken (CheckLinks, every night), or a page in the bin or gone for good. A link to a draft is none: the site leaves
 * it out until the page goes live. It counts the places, names the first in the order of the page with why, and the
 * strips that hold one, each once, as the opbouw names them.
 */
final readonly class BrokenLinkSource implements AttentionSource
{
    public function items(Page $page, AttentionContext $context): array
    {
        $broken = [];

        foreach (ListWorkingCopyLinks::run($page, $page->linkPlaces) as $place) {
            $link = $place->link;

            if ($link !== null && self::standing($link)->isBroken()) {
                $broken[] = [$place, $link];
            }
        }

        if ($broken === []) {
            return [];
        }

        [$place, $link] = $broken[0];
        $standing = self::standing($link);

        return [new AttentionItem(AttentionReason::BrokenLink, AttentionSeverity::High, [
            'count' => count($broken),
            'target' => match ($standing) {
                LinkStanding::InBin => (string) $link->page?->title,
                LinkStanding::Gone => '',
                default => (string) $link->url,
            },
            'problem' => $standing === LinkStanding::Broken ? ($link->check_reason->value ?? $standing->value) : $standing->value,
            'strip' => $place->strip_id,
        ], self::names($page, array_map(static fn (array $pair): string => $pair[0]->strip_id, $broken)))];
    }

    /**
     * Whether a visitor reaches a destination loaded with its page (in the bin too).
     */
    private static function standing(Link $link): LinkStanding
    {
        return LinkStanding::of($link->kind, $link->check_status, $link->page?->status, $link->page?->trashed() ?? false);
    }

    /**
     * The strips that hold a broken link, each once, in the order of the page: by a few words of what they hold, else
     * the name of their type.
     *
     * @param  list<string>  $ids  the strips of the broken places
     * @return list<string>
     */
    private static function names(Page $page, array $ids): array
    {
        $names = [];

        foreach (ListEditableStrips::run($page)->strips as $strip) {
            if (in_array($strip->id, $ids, true)) {
                $names[] = $strip->summary ?? $strip->label;
            }
        }

        return $names;
    }
}
