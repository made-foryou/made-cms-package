<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Data\PageSearchOption;
use Made\CmsPackage\Content\Data\PagesOverview;
use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\PageTypes\PageTypes;

/**
 * The search of the pages screen (design 5.3–5.6): a window per list with its options to tick, each with its number of
 * pages over the whole site, the switches, a chip for everything the search holds with the address without it, and how
 * many pages it shows. Soort shows only for a site with more than one kind of page, Tags only for a site with tags.
 */
final class PageFilterBar
{
    /**
     * @return array{
     *     lists: list<array{key: string, label: string, title: string, options: list<array{id: string, value: string, name: string, count: int, pages: string, on: bool}>, note: string|null, manage: string|null}>,
     *     switches: list<array{key: string, label: string, count: int, on: bool, dot: bool}>,
     *     chips: list<array{name: string, label: string, url: string}>,
     *     filtered: bool,
     *     found: string,
     *     clear: string,
     * }
     */
    public static function of(PagesOverview $overview, Menus $menus, PageTypes $types, string $locale): array
    {
        $search = $overview->search;
        $total = $overview->count(PageFilter::All);
        $names = [];

        foreach (PageFacet::cases() as $facet) {
            foreach ($overview->options($facet) as $option) {
                $names[$facet->value][$option->value] = self::name($facet, $option->value, $overview, $menus, $types, $locale);
            }
        }

        return [
            'lists' => array_values(array_map(
                static fn (PageFacet $facet): array => self::list($facet, $overview->options($facet), $search, $names[$facet->value] ?? [], $locale),
                array_filter(PageFacet::cases(), static fn (PageFacet $facet): bool => self::offers($facet, $overview->options($facet))),
            )),
            'switches' => array_map(static fn (string $key, PageFilter $filter): array => [
                'key' => $key,
                'label' => self::text('switches.'.$key, [], $locale),
                'count' => $overview->count($filter),
                'on' => in_array($filter, $search->filters, true),
                'dot' => $filter === PageFilter::Attention,
            ], array_keys(PagesAddress::SWITCHES), PagesAddress::SWITCHES),
            'chips' => self::chips($search, $names, $locale),
            'filtered' => $search->isFiltered(),
            'found' => $search->isFiltered()
                ? trans_choice('made-cms-package::pages.filters.count', $total, ['found' => count($overview->found), 'total' => $total], $locale)
                : trans_choice('made-cms-package::pages.filters.all', $total, ['total' => $total], $locale),
            'clear' => PageLinks::index(),
        ];
    }

    /**
     * Whether a list has something to choose: Soort only next to an ordinary page, Tags only with a tag.
     *
     * @param  list<PageSearchOption>  $options
     */
    private static function offers(PageFacet $facet, array $options): bool
    {
        return match ($facet) {
            PageFacet::Type => count($options) > 1,
            PageFacet::Tags => $options !== [],
            default => true,
        };
    }

    /**
     * A window: the name of its button after what is ticked ("Status", "Status: live", "Status: 2 gekozen"), its
     * options and what its foot says.
     *
     * @param  list<PageSearchOption>  $options
     * @param  array<string, array{name: string, fixed: bool}>  $names
     * @return array{key: string, label: string, title: string, options: list<array{id: string, value: string, name: string, count: int, pages: string, on: bool}>, note: string|null, manage: string|null}
     */
    private static function list(PageFacet $facet, array $options, PageSearch $search, array $names, string $locale): array
    {
        $list = self::text('lists.'.$facet->value, [], $locale);
        $chosen = $search->chosen($facet);
        $one = count($chosen) === 1 ? ($names[$chosen[0]] ?? null) : null;

        return [
            'key' => $facet->value,
            'label' => match (true) {
                $chosen === [] => $list,
                $one !== null => self::text('one', ['list' => $list, 'option' => $one['fixed'] ? mb_strtolower($one['name']) : $one['name']], $locale),
                default => self::text('more', ['list' => $list, 'count' => count($chosen)], $locale),
            },
            'title' => self::text('window', ['list' => mb_strtolower($list)], $locale),
            'options' => array_map(static fn (PageSearchOption $option): array => [
                'id' => 'made-cms-filter-'.$facet->value.'-'.$option->value,
                'value' => $option->value,
                'name' => $names[$option->value]['name'] ?? $option->value,
                'count' => $option->pages,
                'pages' => trans_choice('made-cms-package::pages.menus.pages', $option->pages, [], $locale),
                'on' => in_array($option->value, $chosen, true),
            ], $options),
            'note' => match ($facet) {
                PageFacet::Status, PageFacet::Menu => self::text('notes.'.$facet->value, [], $locale),
                default => null,
            },
            'manage' => $facet === PageFacet::Tags ? PageLinks::tagsScreen() : null,
        ];
    }

    /**
     * Everything the search holds, each with the address without it: the options of every list in their order, the
     * switches, then the text.
     *
     * @param  array<string, array<string, array{name: string, fixed: bool}>>  $names
     * @return list<array{name: string, label: string, url: string}>
     */
    private static function chips(PageSearch $search, array $names, string $locale): array
    {
        $chips = [];
        $chip = static fn (string $name, string $url): array => [
            'name' => $name,
            'label' => self::text('chip_remove', ['name' => $name], $locale),
            'url' => $url,
        ];

        foreach (PageFacet::cases() as $facet) {
            foreach ($search->chosen($facet) as $value) {
                $name = $names[$facet->value][$value]['name'] ?? $value;
                $chips[] = $chip(
                    $facet === PageFacet::Tags ? self::text('chip_tag', ['name' => $name], $locale) : $name,
                    PagesAddress::without($search, $facet->value, $value),
                );
            }
        }

        foreach (PagesAddress::SWITCHES as $key => $filter) {
            if (in_array($filter, $search->filters, true)) {
                $chips[] = $chip(self::text('switches.'.$key, [], $locale), PagesAddress::without($search, $key));
            }
        }

        if ($search->text !== '') {
            $chips[] = $chip(self::text('chip_text', ['text' => $search->text], $locale), PagesAddress::without($search, 'q'));
        }

        return $chips;
    }

    /**
     * The name of an option, and whether it is a fixed word of the CMS rather than a name the site or an editor gave.
     *
     * @return array{name: string, fixed: bool}
     */
    private static function name(PageFacet $facet, string $value, PagesOverview $overview, Menus $menus, PageTypes $types, string $locale): array
    {
        return match ($facet) {
            PageFacet::Status => ['name' => (string) __('made-cms-package::pages.state.'.$value, [], $locale), 'fixed' => true],
            PageFacet::Menu => match (true) {
                $value === Menus::MAIN => ['name' => (string) __('made-cms-package::pages.menus.main', [], $locale), 'fixed' => true],
                $value === PageSearch::NO_MENU => ['name' => (string) __('made-cms-package::pages.menus.none', [], $locale), 'fixed' => true],
                default => ['name' => $menus->has($value) ? $menus->find($value)->name : $value, 'fixed' => false],
            },
            PageFacet::Type => [
                'name' => PageTypeName::of($types, $value === PageSearch::NO_TYPE ? null : $value, $locale),
                'fixed' => $value === PageSearch::NO_TYPE,
            ],
            PageFacet::Tags => ['name' => $overview->tags->find((int) $value)->name ?? $value, 'fixed' => false],
        };
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace, string $locale): string
    {
        return (string) __('made-cms-package::pages.filters.'.$key, $replace, $locale);
    }
}
