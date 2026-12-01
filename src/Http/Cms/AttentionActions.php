<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Models\Page;

/**
 * Where the action of an attention point of a page leads: the one place that ties a reason to an address and to the
 * screen it needs. Content knows the reason, never the screens; an action towards a screen the editor does not open
 * shows no link, so the page never links to a 403.
 */
final class AttentionActions
{
    /**
     * A photo without an alt text leads where its alt text holds everywhere (MissingAltLinks): Alt-teksten with the
     * first photo open, else Media with the one photo chosen or the photos without one. More than one h1 leads to the overview Koppen of the
     * edit shell, only for an editor who chooses the level of a heading (Meta-overzicht). A broken link leads where it
     * is mended (BrokenLinkLinks): Links, else the strip that holds the first.
     *
     * @param  list<Screen>  $screens  the screens of the editor (ListScreens)
     */
    public static function url(AttentionItem $item, Page $page, array $screens): ?string
    {
        [$url, $screen] = match ($item->reason) {
            AttentionReason::MetaDescriptionMissing, AttentionReason::MetaTitleTooLong, AttentionReason::MetaDescriptionTooLong, AttentionReason::MetaTitleShared => ['#made-cms-google', null],
            AttentionReason::PublicationOverdue => ['#made-cms-basis', null],
            AttentionReason::StaleDraft, AttentionReason::Empty, AttentionReason::PublicationFailed => [PageLinks::edit($page), Screen::Pages],
            AttentionReason::ImageWithoutAlt => [
                MissingAltLinks::url($screens, (int) ($item->details['count'] ?? 0), (int) ($item->details['media'] ?? 0)),
                null,
            ],
            AttentionReason::ManyH1 => [PageLinks::headings($page), Screen::MetaTags],
            AttentionReason::BrokenLink => [
                BrokenLinkLinks::url($screens, $page, isset($item->details['strip']) ? (string) $item->details['strip'] : null),
                null,
            ],
        };

        return $screen === null || in_array($screen, $screens, true) ? $url : null;
    }
}
