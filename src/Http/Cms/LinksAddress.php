<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkView;

/**
 * The address of the screen Links, the one place that reads and writes it: `view=pages`, `filter`, `link` (the
 * destination that is open), `page` (the page that is open) and `shown`, in that order. A screen never refuses its
 * address: what it does not know is left out. The panel and the open page are the anchor the browser jumps to.
 */
final class LinksAddress
{
    public const string PANEL = 'made-cms-afwerken';

    /** The form "Vervang" in the panel of a destination. */
    public const string REPLACE = 'made-cms-vervang';

    /** How many destinations or pages the screen shows at a time. */
    public const int ROUND = 50;

    /** The most the address asks for, a hundred rounds; more is one round. */
    public const int MOST = 5000;

    /**
     * @param  array<array-key, mixed>  $query  the address as PHP reads it, or the hidden fields of a form (self::fields())
     */
    public static function read(array $query): LinkSearch
    {
        return new LinkSearch(
            view: LinkView::tryFrom(AddressQuery::text($query, 'view', 20)) ?? LinkView::Destinations,
            filter: LinkFilter::tryFrom(AddressQuery::text($query, 'filter', 20)),
            linkId: AddressQuery::id($query, 'link'),
            pageId: AddressQuery::id($query, 'page'),
        );
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    public static function shown(array $query): int
    {
        return AddressQuery::shown($query, self::ROUND, self::MOST);
    }

    /**
     * The screen at a destination, or at the list of them without one.
     */
    public static function destination(?int $link = null, ?LinkFilter $filter = null, int $shown = self::ROUND): string
    {
        return self::url(new LinkSearch(filter: $filter, linkId: $link), $shown).($link === null ? '' : '#'.self::PANEL);
    }

    /**
     * The screen at the form "Vervang" of a destination.
     */
    public static function replacing(int $link, ?LinkFilter $filter = null, int $shown = self::ROUND): string
    {
        return self::url(new LinkSearch(filter: $filter, linkId: $link), $shown).'#'.self::REPLACE;
    }

    /**
     * The screen at a page with its links open, or at the list of the pages without one.
     */
    public static function page(?int $page = null, ?LinkFilter $filter = null, int $shown = self::ROUND): string
    {
        return self::url(new LinkSearch(LinkView::Pages, $filter, pageId: $page), $shown).($page === null ? '' : '#'.self::pageRow($page));
    }

    /**
     * The row of a page in the view of the pages, the place its links open.
     */
    public static function pageRow(int $page): string
    {
        return 'made-cms-pagina-'.$page;
    }

    public static function url(LinkSearch $search, int $shown = self::ROUND): string
    {
        $query = self::query($search, $shown);

        return Menu::url(Screen::Links).($query === [] ? '' : '?'.PageLinks::query($query));
    }

    /**
     * The address as the hidden fields of a form, so its answer goes back to the screen as it was.
     *
     * @return array<string, string>
     */
    public static function query(LinkSearch $search, int $shown = self::ROUND): array
    {
        return array_filter([
            'view' => $search->view === LinkView::Destinations ? '' : $search->view->value,
            'filter' => $search->filter->value ?? '',
            'link' => $search->view === LinkView::Destinations ? (string) $search->linkId : '',
            'page' => $search->view === LinkView::Pages ? (string) $search->pageId : '',
            'shown' => $shown > self::ROUND ? (string) $shown : '',
        ], static fn (string $value): bool => $value !== '');
    }

    public static function update(int $link): string
    {
        return self::route('links.update', ['link' => $link]);
    }

    /**
     * Where "Nu controleren" asks one address again.
     */
    public static function check(int $link): string
    {
        return self::route('links.check', ['link' => $link]);
    }

    /**
     * Where "Vervang" sends every place of a destination to another.
     */
    public static function replace(int $link): string
    {
        return self::route('links.replace', ['link' => $link]);
    }

    /**
     * Where "opnieuw controleren" starts a round over every address.
     */
    public static function checkAll(): string
    {
        return self::route('links.check-all');
    }

    /**
     * @param  array<string, int>  $parameters
     */
    private static function route(string $name, array $parameters = []): string
    {
        return request()->getBaseUrl().route('made-cms-package.'.$name, $parameters, false);
    }
}
