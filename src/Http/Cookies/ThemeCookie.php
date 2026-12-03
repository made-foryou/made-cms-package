<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cookies;

use Illuminate\Http\Request;
use Made\CmsPackage\Access\Enums\Theme;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The theme of the CMS this browser remembers (functional, a year): set when an editor chooses one, logs in or logs out,
 * so the login before the next login looks like the CMS. A logged-in editor gets the theme of the account instead.
 */
final class ThemeCookie
{
    public const string NAME = 'made_cms_theme';

    private const int LIFETIME_MINUTES = 60 * 24 * 365;

    public static function read(Request $request): ?Theme
    {
        $value = $request->cookie(self::NAME);

        return is_string($value) ? Theme::tryFrom($value) : null;
    }

    public static function make(Theme $theme): Cookie
    {
        return cookie(self::NAME, $theme->value, self::LIFETIME_MINUTES, secure: null, httpOnly: true, sameSite: 'lax');
    }
}
