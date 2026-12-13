<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Enums\MetaFilter;
use Made\CmsPackage\Content\Enums\PageKind;

/**
 * The addresses of the Meta-overzicht: the screen at a filter, a page and the points done this round, and saving a
 * page. A link that opens a page lands on the panel beside the list, also on a narrow screen where it lies below.
 */
final class MetaLinks
{
    public const string PANEL = 'made-cms-afwerken';

    /** The words of the kinds in the address (`soort`); any other word, "alles" too, shows both. */
    private const array KINDS = ['paginas' => PageKind::Page, 'berichten' => PageKind::Article];

    public static function screen(?MetaFilter $filter = null, ?int $page = null, int $done = 0, bool $panel = false, ?PageKind $kind = null): string
    {
        $query = array_filter([
            'soort' => self::kindWord($kind),
            'filter' => $filter?->value,
            'page' => $page,
            'done' => $done > 0 ? $done : null,
        ], static fn (string|int|null $value): bool => $value !== null);

        return Menu::url(Screen::MetaTags)
            .($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986))
            .($panel ? '#'.self::PANEL : '');
    }

    /**
     * The kind a word of the address names, null for both: what the screen does not know it leaves out.
     */
    public static function kind(mixed $word): ?PageKind
    {
        return is_string($word) ? (self::KINDS[$word] ?? null) : null;
    }

    public static function kindWord(?PageKind $kind): ?string
    {
        $word = $kind === null ? false : array_search($kind, self::KINDS, true);

        return is_string($word) ? $word : null;
    }

    public static function update(int $page): string
    {
        return request()->getBaseUrl().route('made-cms-package.meta-tags.update', ['page' => $page], false);
    }
}
