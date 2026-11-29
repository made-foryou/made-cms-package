<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Enums\AltFilter;

/**
 * The addresses of the screen Alt-teksten: the screen at a round, an image and the images done this round, and saving
 * an image. A link that opens an image lands on its panel, also on a narrow screen where it lies below the image.
 */
final class AltTextLinks
{
    public const string PANEL = 'made-cms-afwerken';

    public static function screen(?AltFilter $filter = null, ?int $file = null, int $done = 0, bool $panel = false): string
    {
        $query = array_filter([
            'filter' => $filter?->value,
            'file' => $file,
            'done' => $done > 0 ? $done : null,
        ], static fn (string|int|null $value): bool => $value !== null);

        return Menu::url(Screen::AltTexts)
            .($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986))
            .($panel ? '#'.self::PANEL : '');
    }

    /**
     * The screen with this image open in the round of its standing: where another screen sends the editor to fill in
     * an alt text.
     */
    public static function image(int $file): string
    {
        return self::screen(file: $file, panel: true);
    }

    public static function update(int $file): string
    {
        return request()->getBaseUrl().route('made-cms-package.alt-texts.update', ['media' => $file], false);
    }
}
