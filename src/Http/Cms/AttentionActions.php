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
     * The content of a page leads to its edit shell, for whoever opens the screen of the page (PageScreen::of()). A
     * photo without an alt text leads where its alt text holds everywhere (MissingAltLinks): Alt-teksten with the first
     * photo open, else Media with the one photo chosen or the photos without one; the photo of an article else to its
     * card In de lijst, where the crop step asks for it; so does the description of an article, which follows its
     * summary. More than one h1 leads to the overview Koppen of the edit shell,
     * only for an editor who chooses the level of a heading (Meta-overzicht). A broken link leads where it is mended
     * (BrokenLinkLinks): Links, else the strip that holds the first. A late planned publication leads to where it is
     * planned on the screen itself: the card De basis of a page, the card Publiceren of an article.
     *
     * @param  list<Screen>  $screens  the screens of the editor (ListScreens)
     */
    public static function url(AttentionItem $item, Page $page, array $screens): ?string
    {
        $own = PageScreen::of($page);

        [$url, $needs] = match ($item->reason) {
            AttentionReason::MetaDescriptionMissing => [$own === Screen::Pages ? '#made-cms-google' : '#made-cms-lijst', []],
            AttentionReason::MetaTitleTooLong, AttentionReason::MetaDescriptionTooLong, AttentionReason::MetaTitleShared => ['#made-cms-google', []],
            AttentionReason::PublicationOverdue => ['#'.($own === Screen::Pages ? 'made-cms-basis' : PageScreen::PUBLICATION), []],
            AttentionReason::StaleDraft, AttentionReason::UnpublishedChanges, AttentionReason::Empty, AttentionReason::PublicationFailed => [PageLinks::edit($page), [$own]],
            AttentionReason::ImageWithoutAlt => [
                MissingAltLinks::url($screens, (int) ($item->details['count'] ?? 0), (int) ($item->details['media'] ?? 0)),
                [],
            ],
            AttentionReason::ArticlePhotoWithoutAlt => [MissingAltLinks::url($screens, 1, (int) ($item->details['media'] ?? 0)) ?? '#made-cms-lijst', []],
            AttentionReason::ArticlePhotoMissing, AttentionReason::ArticleSummaryMissing => ['#made-cms-lijst', []],
            AttentionReason::ManyH1 => [PageLinks::headings($page), [Screen::MetaTags, $own]],
            AttentionReason::BrokenLink => [
                BrokenLinkLinks::url($screens, $page, isset($item->details['strip']) ? (string) $item->details['strip'] : null),
                [],
            ],
        };

        foreach ($needs as $screen) {
            if (! in_array($screen, $screens, true)) {
                return null;
            }
        }

        return $url;
    }
}
