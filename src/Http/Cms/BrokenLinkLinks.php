<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Models\Page;

/**
 * Where a page sends an editor to mend a broken link: the one place that decides it. Links for whoever opens it, which
 * mends a destination on every page at once (#82); else the strip that holds it in the edit shell, for whoever opens the
 * screen of the page (PageScreen::of()); else nowhere, so a screen never links to a 403.
 */
final class BrokenLinkLinks
{
    /**
     * The screen the editor mends a broken link of the page on, null for none: Links, or the screen of the page for its
     * edit shell.
     *
     * @param  list<Screen>  $screens  the screens of the editor (ListScreens)
     */
    public static function screen(array $screens, Page $page): ?Screen
    {
        return match (true) {
            in_array(Screen::Links, $screens, true) => Screen::Links,
            in_array(PageScreen::of($page), $screens, true) => PageScreen::of($page),
            default => null,
        };
    }

    /**
     * The address for a broken link of a page, $strip the strip that holds the first.
     *
     * @param  list<Screen>  $screens
     */
    public static function url(array $screens, Page $page, ?string $strip): ?string
    {
        return match (self::screen($screens, $page)) {
            Screen::Links => LinksAddress::page($page->id),
            null => null,
            default => PageLinks::edit($page, $strip),
        };
    }
}
