<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;

/**
 * Where another screen sends an editor to fill in the alt text of a photo: the one place that decides it. Alt-teksten
 * for whoever opens it, with the photo open; else Media, with the photo chosen (or the images without one); else
 * nowhere, so a screen never links to a 403.
 */
final class MissingAltLinks
{
    /**
     * The screen the editor fills in an alt text on, null for none.
     *
     * @param  list<Screen>  $screens  the screens of the editor (ListScreens)
     */
    public static function screen(array $screens): ?Screen
    {
        return match (true) {
            in_array(Screen::AltTexts, $screens, true) => Screen::AltTexts,
            in_array(Screen::Media, $screens, true) => Screen::Media,
            default => null,
        };
    }

    /**
     * The address for $count photos without an alt text, $first the one the page shows first.
     *
     * @param  list<Screen>  $screens
     */
    public static function url(array $screens, int $count, int $first): ?string
    {
        return match (self::screen($screens)) {
            Screen::AltTexts => AltTextLinks::image($first),
            Screen::Media => MediaLinks::missingAlt($count, $first),
            default => null,
        };
    }

    /**
     * The address for one photo, with ":media" where a script puts its id; null for none.
     *
     * @param  list<Screen>  $screens
     */
    public static function pattern(array $screens): ?string
    {
        $url = self::url($screens, 1, PHP_INT_MAX);

        return $url === null ? null : str_replace((string) PHP_INT_MAX, ':media', $url);
    }
}
