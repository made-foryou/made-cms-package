<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * The words of the search of a screen that filters (PageFilterBar, NewsFilterBar): the name of the button of a window
 * after what is ticked in it, what the window is called for a screen reader, and a chip of what the search holds with
 * the address without it. The words are those of `pages.filters`, the same on every screen.
 */
final class FilterWindow
{
    /**
     * "Status", "Status: live" or "Status: 2 gekozen". A fixed word of the CMS goes in lower case after the colon; a
     * name the site or an editor gave keeps its capitals.
     *
     * @param  list<array{name: string, fixed: bool}>  $chosen  the options ticked in the window
     */
    public static function label(string $list, array $chosen, string $locale): string
    {
        return match (count($chosen)) {
            0 => $list,
            1 => self::text('one', ['list' => $list, 'option' => $chosen[0]['fixed'] ? mb_strtolower($chosen[0]['name']) : $chosen[0]['name']], $locale),
            default => self::text('more', ['list' => $list, 'count' => count($chosen)], $locale),
        };
    }

    /**
     * "Filter op status": the name of the group of options of a window.
     */
    public static function title(string $list, string $locale): string
    {
        return self::text('window', ['list' => mb_strtolower($list)], $locale);
    }

    /**
     * @return array{name: string, label: string, url: string}
     */
    public static function chip(string $name, string $url, string $locale): array
    {
        return ['name' => $name, 'label' => self::text('chip_remove', ['name' => $name], $locale), 'url' => $url];
    }

    /**
     * The chip of the text of a search: the text between quotes.
     *
     * @return array{name: string, label: string, url: string}
     */
    public static function textChip(string $text, string $url, string $locale): array
    {
        return self::chip(self::text('chip_text', ['text' => $text], $locale), $url, $locale);
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace, string $locale): string
    {
        return (string) __('made-cms-package::pages.filters.'.$key, $replace, $locale);
    }
}
