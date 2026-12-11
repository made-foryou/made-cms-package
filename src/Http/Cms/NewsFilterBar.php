<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\NewsOverview;
use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Data\PageSearchOption;
use Made\CmsPackage\Content\Enums\ArticleState;

/**
 * The search of the news screen (design 1.1), in the shape of PageFilterBar so the same windows and chips draw it: the
 * windows Status and Categorie (only with a category) with their options and their articles over the whole collection,
 * the switches, a chip for everything the search holds with the address without it, and how many articles it shows.
 */
final class NewsFilterBar
{
    /**
     * @return array{
     *     lists: list<array{key: string, label: string, title: string, options: list<array{id: string, value: string, name: string, count: int, pages: string, on: bool}>, note: string|null, manage: array{url: string, label: string}|null}>,
     *     switches: list<array{key: string, label: string, count: int, on: bool, dot: bool}>,
     *     chips: list<array{name: string, label: string, url: string}>,
     *     filtered: bool,
     *     found: string,
     *     clear: string,
     * }
     */
    public static function of(NewsOverview $overview, string $locale): array
    {
        $search = $overview->search;
        $total = $overview->total();
        $chosen = array_map(static fn (ArticleState $state): string => $state->value, $search->states);
        $list = self::text('filters.lists.status', [], $locale);
        $categories = self::categoryNames($overview, $locale);
        $chips = array_map(
            static fn (ArticleState $state): array => FilterWindow::chip(self::state($state->value, $locale), NewsAddress::without($search, 'status', $state->value), $locale),
            $search->states,
        );

        foreach ($search->categories as $value) {
            $chips[] = FilterWindow::chip($categories[$value]['name'] ?? $value, NewsAddress::without($search, 'category', $value), $locale);
        }

        foreach (self::switches($overview, $locale) as $switch) {
            if ($switch['on']) {
                $chips[] = FilterWindow::chip($switch['label'], NewsAddress::without($search, $switch['key']), $locale);
            }
        }

        if ($search->text !== '') {
            $chips[] = FilterWindow::textChip($search->text, NewsAddress::without($search, 'q'), $locale);
        }

        return [
            'lists' => [[
                'key' => 'status',
                'label' => FilterWindow::label($list, array_map(static fn (string $value): array => ['name' => self::state($value, $locale), 'fixed' => true], $chosen), $locale),
                'title' => FilterWindow::title($list, $locale),
                'options' => array_map(static fn (PageSearchOption $option): array => [
                    'id' => 'made-cms-filter-status-'.$option->value,
                    'value' => $option->value,
                    'name' => self::state($option->value, $locale),
                    'count' => $option->pages,
                    'pages' => trans_choice('made-cms-package::news.groups.articles', $option->pages, [], $locale),
                    'on' => in_array($option->value, $chosen, true),
                ], $overview->options),
                'note' => self::text('filters.notes.status', [], $locale),
                'manage' => null,
            ], ...self::categoryList($overview, $categories, $locale)],
            'switches' => self::switches($overview, $locale),
            'chips' => $chips,
            'filtered' => $search->isFiltered(),
            'found' => $search->isFiltered()
                ? trans_choice('made-cms-package::news.filters.count', $total, ['found' => count($overview->found), 'total' => $total], $locale)
                : trans_choice('made-cms-package::news.filters.all', $total, ['total' => $total], $locale),
            'clear' => NewsAddress::url(new NewsSearch),
        ];
    }

    /**
     * The window Categorie: the categories in their order and Zonder categorie last, each with its articles over the
     * whole collection, and the way to the screen Categorieën in its foot; none without a category.
     *
     * @param  array<string, array{name: string, fixed: bool}>  $names
     * @return list<array{key: string, label: string, title: string, options: list<array{id: string, value: string, name: string, count: int, pages: string, on: bool}>, note: string|null, manage: array{url: string, label: string}|null}>
     */
    private static function categoryList(NewsOverview $overview, array $names, string $locale): array
    {
        if ($overview->categoryOptions === []) {
            return [];
        }

        $list = self::text('filters.lists.category', [], $locale);
        $chosen = $overview->search->categories;

        return [[
            'key' => 'category',
            'label' => FilterWindow::label($list, array_map(static fn (string $value): array => $names[$value] ?? ['name' => $value, 'fixed' => false], $chosen), $locale),
            'title' => FilterWindow::title($list, $locale),
            'options' => array_map(static fn (PageSearchOption $option): array => [
                'id' => 'made-cms-filter-category-'.$option->value,
                'value' => $option->value,
                'name' => $names[$option->value]['name'] ?? $option->value,
                'count' => $option->pages,
                'pages' => trans_choice('made-cms-package::news.groups.articles', $option->pages, [], $locale),
                'on' => in_array($option->value, $chosen, true),
            ], $overview->categoryOptions),
            'note' => null,
            'manage' => ['url' => NewsLinks::categories(), 'label' => self::text('categories.manage', [], $locale)],
        ]];
    }

    /**
     * The name of every option of the window Categorie by its value; Zonder categorie is a fixed word of the CMS.
     *
     * @return array<string, array{name: string, fixed: bool}>
     */
    private static function categoryNames(NewsOverview $overview, string $locale): array
    {
        $names = [NewsSearch::NO_CATEGORY => ['name' => self::text('filters.without_category', [], $locale), 'fixed' => true]];

        foreach ($overview->categories->all as $category) {
            $names[$category->slug] = ['name' => $category->name, 'fixed' => false];
        }

        return $names;
    }

    /**
     * The switches in their order, each with its articles over the whole collection: Uitgelicht first (design 1.1),
     * counting the featured articles that are not on the site yet too.
     *
     * @return list<array{key: string, label: string, count: int, on: bool, dot: bool}>
     */
    private static function switches(NewsOverview $overview, string $locale): array
    {
        return [
            [
                'key' => 'featured',
                'label' => self::text('filters.switches.featured', [], $locale),
                'count' => count($overview->withFeatured()),
                'on' => $overview->search->featured,
                'dot' => false,
            ],
            [
                'key' => 'attention',
                'label' => (string) __('made-cms-package::pages.filters.switches.attention', [], $locale),
                'count' => count($overview->withAttention()),
                'on' => $overview->search->attention,
                'dot' => true,
            ],
            [
                'key' => 'changes',
                'label' => (string) __('made-cms-package::pages.filters.switches.changes', [], $locale),
                'count' => count($overview->withChanges()),
                'on' => $overview->search->changes,
                'dot' => false,
            ],
        ];
    }

    private static function state(string $value, string $locale): string
    {
        return self::text('state.'.$value, [], $locale);
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace, string $locale): string
    {
        return (string) __('made-cms-package::news.'.$key, $replace, $locale);
    }
}
