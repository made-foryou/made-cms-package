<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Enums\ArticleState;

/**
 * The address of the news screen, the one place that reads and writes it: `q`, `status[]`, `category[]` (the slugs of
 * categories, or `no_category`), `featured=1`, `attention=1`, `changes=1` and `shown`, in that order. A screen never refuses its address: what is no option is left
 * out, a single value counts as a list of one, and a number of articles that is no whole round shows one round. A form
 * of a row carries it under self::CARRIED, so its answer goes back to the list as it was.
 */
final class NewsAddress
{
    public const int MAX_SEARCH = 255;

    /** The key under which a form of a row carries the address of the screen, apart from its own fields. */
    public const string CARRIED = 'screen';

    /**
     * How many articles on the site, or found, the screen shows at a time (design: honderden berichten).
     */
    public const int ROUND = 50;

    /**
     * The most articles the address asks for, a hundred rounds; more is one round.
     */
    public const int MOST = 5000;

    /**
     * @param  array<array-key, mixed>  $query  the address as PHP reads it
     */
    public static function read(array $query): NewsSearch
    {
        return new NewsSearch(
            text: AddressQuery::text($query, 'q', self::MAX_SEARCH),
            states: array_values(array_filter(array_map(ArticleState::tryFrom(...), AddressQuery::values($query, 'status')))),
            attention: AddressQuery::isOn($query, 'attention'),
            changes: AddressQuery::isOn($query, 'changes'),
            featured: AddressQuery::isOn($query, 'featured'),
            categories: AddressQuery::values($query, 'category'),
        );
    }

    /**
     * How many articles the lists show that come in rounds: a whole number of rounds, at most self::MOST.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function shown(array $query): int
    {
        $shown = $query['shown'] ?? null;
        $number = is_string($shown) && preg_match('/^[1-9][0-9]{0,5}$/', $shown) === 1 ? (int) $shown : 0;

        return $number >= self::ROUND && $number <= self::MOST && $number % self::ROUND === 0 ? $number : self::ROUND;
    }

    /**
     * The address of a search, only what it holds: the statuses as their values, a switch that is on as `1`, and the
     * articles shown past the first round.
     *
     * @return array<string, string|list<string>>
     */
    public static function query(NewsSearch $search, int $shown = self::ROUND): array
    {
        return AddressQuery::filled([
            'q' => $search->text,
            'status' => array_map(static fn (ArticleState $state): string => $state->value, $search->states),
            'category' => $search->categories,
            'featured' => $search->featured ? '1' : '',
            'attention' => $search->attention ? '1' : '',
            'changes' => $search->changes ? '1' : '',
            'shown' => $shown > self::ROUND ? (string) $shown : '',
        ]);
    }

    public static function url(NewsSearch $search, int $shown = self::ROUND): string
    {
        return self::index(self::query($search, $shown));
    }

    /**
     * The address of a search without one status, or without a whole key: the text or a switch. It starts at the
     * first round again, as every other search does.
     */
    public static function without(NewsSearch $search, string $key, ?string $value = null): string
    {
        $query = self::query($search);
        $current = $query[$key] ?? '';
        $query[$key] = is_array($current) && $value !== null ? array_values(array_diff($current, [$value])) : '';

        return self::index(AddressQuery::filled($query));
    }

    /**
     * The address of a search with a category on, or off when it is on already: the label of a row. It starts at the
     * first round again, as every other search does.
     */
    public static function withCategory(NewsSearch $search, string $slug): string
    {
        $categories = in_array($slug, $search->categories, true)
            ? array_values(array_diff($search->categories, [$slug]))
            : [...$search->categories, $slug];

        return self::url(new NewsSearch(
            text: $search->text,
            states: $search->states,
            attention: $search->attention,
            changes: $search->changes,
            featured: $search->featured,
            categories: $categories,
        ));
    }

    /**
     * The search and its rounds as hidden fields of a form of a row, under self::CARRIED.
     *
     * @return list<array{name: string, value: string}>
     */
    public static function fields(NewsSearch $search, int $shown): array
    {
        $fields = [];

        foreach (self::query($search, $shown) as $key => $value) {
            foreach (is_array($value) ? $value : [$value] as $one) {
                $fields[] = ['name' => self::CARRIED.'['.$key.']'.(is_array($value) ? '[]' : ''), 'value' => $one];
            }
        }

        return $fields;
    }

    /**
     * The address a form of a row carried (self::fields()), as the screen reads it: what is no option left out.
     */
    public static function carried(mixed $carried): string
    {
        $query = is_array($carried) ? $carried : [];

        return self::url(self::read($query), self::shown($query));
    }

    /**
     * The address that shows one round more of the same search.
     */
    public static function more(NewsSearch $search, int $shown): string
    {
        return self::url($search, $shown + self::ROUND);
    }

    /**
     * @param  array<string, string|list<string>>  $query
     */
    private static function index(array $query): string
    {
        return request()->getBaseUrl().route('made-cms-package.screens.news', [], false).($query === [] ? '' : '?'.PageLinks::query($query));
    }
}
