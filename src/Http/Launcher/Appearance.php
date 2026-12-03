<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Made\CmsPackage\Access\Enums\Theme;

/**
 * How a theme looks in a document of the CMS, the one place for it: the server writes it into the page and the account
 * menu hands it to account.js, which only applies it. The dark styles are a stylesheet of their own whose media decides
 * whether they count, so a chosen theme never needs a rule of the stylesheet twice.
 *
 * @phpstan-type Look array{theme: string, scheme: string, dark: string, colors: array{light: string, dark: string}}
 */
final class Appearance
{
    /** The colour of the browser bar on a phone, as the background of the CMS. */
    public const string LIGHT_COLOR = '#f3f1e8';

    public const string DARK_COLOR = '#0e2b26';

    /**
     * theme   the value, for data-theme on the root and data-made-cms-theme on the launcher
     * scheme  the content of meta color-scheme
     * dark    the media of the dark styles (link[data-theme-dark])
     * colors  the content of meta theme-color for a light and for a dark computer
     *
     * @return Look
     */
    public static function of(Theme $theme): array
    {
        return match ($theme) {
            Theme::System => self::look($theme, 'light dark', '(prefers-color-scheme: dark)', self::LIGHT_COLOR, self::DARK_COLOR),
            Theme::Light => self::look($theme, 'light', 'not all', self::LIGHT_COLOR, self::LIGHT_COLOR),
            Theme::Dark => self::look($theme, 'dark', 'all', self::DARK_COLOR, self::DARK_COLOR),
        };
    }

    /**
     * @return Look
     */
    private static function look(Theme $theme, string $scheme, string $dark, string $onLight, string $onDark): array
    {
        return [
            'theme' => $theme->value,
            'scheme' => $scheme,
            'dark' => $dark,
            'colors' => ['light' => $onLight, 'dark' => $onDark],
        ];
    }
}
