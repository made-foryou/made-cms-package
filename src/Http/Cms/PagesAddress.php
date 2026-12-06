<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;

/**
 * The address of the pages screen, the one place that reads and writes it: `q`, `status[]`, `menu[]`, `type[]`,
 * `tags[]`, `attention=1` and `changes=1`, in that order. A screen never refuses its address: what is no option is left
 * out, a single value counts as a list of one, and the filter of before (`filter=live|draft|attention|hidden`) still
 * finds what it found. Whether the site knows a menu, a page type or a tag is for OpenPagesOverview to say.
 */
final class PagesAddress
{
    public const int MAX_SEARCH = 255;

    /**
     * The name a form of its own carries the search of the screen under, such as the window of the tags of a row, whose
     * own `tags[]` are the tags of its page.
     */
    public const string CARRIED = 'screen';

    /**
     * A key of a menu or a page type (StripTypes::KEY_PATTERN), at most a hundred characters.
     */
    private const string KEY = '/^[a-z][a-z0-9-]{0,99}$/';

    /**
     * The id of a tag, without a sign and short enough to stay a whole number.
     */
    private const string ID = '/^[1-9][0-9]{0,17}$/';

    /**
     * The switches of the screen by their key in the address, in their order.
     */
    private const array SWITCHES = ['attention' => PageFilter::Attention, 'changes' => PageFilter::Draft];

    /**
     * @param  array<array-key, mixed>  $query  the address as PHP reads it, or what a form carries under self::CARRIED
     */
    public static function read(array $query): PageSearch
    {
        $query = self::withFilterOfBefore($query);
        $text = $query['q'] ?? null;

        return new PageSearch(
            text: is_string($text) ? mb_substr(trim($text), 0, self::MAX_SEARCH) : '',
            filters: array_values(array_filter(
                self::SWITCHES,
                static fn (string $key): bool => filter_var($query[$key] ?? null, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === true,
                ARRAY_FILTER_USE_KEY,
            )),
            states: array_values(array_filter(array_map(PageState::tryFrom(...), self::values($query, PageFacet::Status->value)))),
            menus: self::keys($query, PageFacet::Menu->value, PageSearch::NO_MENU),
            types: self::keys($query, PageFacet::Type->value, PageSearch::NO_TYPE),
            tags: array_map(intval(...), array_values(array_filter(
                self::values($query, PageFacet::Tags->value),
                static fn (string $id): bool => preg_match(self::ID, $id) === 1,
            ))),
        );
    }

    /**
     * The address of a search, only what it holds: every list as its values, a switch that is on as `1`. A filter that
     * is no switch has no place in the address.
     *
     * @return array<string, string|list<string>>
     */
    public static function query(PageSearch $search): array
    {
        $query = ['q' => $search->text];

        foreach (PageFacet::cases() as $facet) {
            $query[$facet->value] = $search->chosen($facet);
        }

        foreach (self::SWITCHES as $key => $filter) {
            $query[$key] = in_array($filter, $search->filters, true) ? '1' : '';
        }

        return self::filled($query);
    }

    public static function url(PageSearch $search): string
    {
        return PageLinks::index(self::query($search));
    }

    /**
     * The address of a search without one value of a list, or without a whole key: the text or a switch.
     */
    public static function without(PageSearch $search, string $key, ?string $value = null): string
    {
        $query = self::query($search);
        $current = $query[$key] ?? '';
        $query[$key] = is_array($current) && $value !== null ? array_values(array_diff($current, [$value])) : '';

        return PageLinks::index(self::filled($query));
    }

    /**
     * The address of a search with a tag on, or off when it is on already.
     */
    public static function withTag(PageSearch $search, int $tagId): string
    {
        $query = self::query($search);
        $tags = $query[PageFacet::Tags->value] ?? [];
        $tags = is_array($tags) ? $tags : [];
        $id = (string) $tagId;
        $query[PageFacet::Tags->value] = in_array($id, $tags, true) ? array_values(array_diff($tags, [$id])) : [...$tags, $id];

        return PageLinks::index(self::filled(self::ordered($query)));
    }

    /**
     * The search as hidden fields of a form of its own, under self::CARRIED.
     *
     * @return list<array{name: string, value: string}>
     */
    public static function fields(PageSearch $search): array
    {
        $fields = [];

        foreach (self::query($search) as $key => $value) {
            foreach (is_array($value) ? $value : [$value] as $one) {
                $fields[] = ['name' => self::CARRIED.'['.$key.']'.(is_array($value) ? '[]' : ''), 'value' => $one];
            }
        }

        return $fields;
    }

    /**
     * The filter of before as the lists and switches of now: live and hidden are a status, draft is the switch
     * "Wijzigingen in concept" and attention the switch "Vraagt aandacht".
     *
     * @param  array<array-key, mixed>  $query
     * @return array<array-key, mixed>
     */
    private static function withFilterOfBefore(array $query): array
    {
        $filter = $query['filter'] ?? null;

        return match ($filter) {
            PageFilter::Live->value, PageFilter::Hidden->value => [...$query, PageFacet::Status->value => [...self::values($query, PageFacet::Status->value), $filter]],
            PageFilter::Draft->value => [...$query, 'changes' => '1'],
            PageFilter::Attention->value => [...$query, 'attention' => '1'],
            default => $query,
        };
    }

    /**
     * The values of a key that are strings, each once: a single value as a list of one, a nested list left out.
     *
     * @param  array<array-key, mixed>  $query
     * @return list<string>
     */
    private static function values(array $query, string $key): array
    {
        $value = $query[$key] ?? [];

        return array_values(array_unique(array_filter(is_array($value) ? $value : [$value], is_string(...))));
    }

    /**
     * The keys of a list that look like a key of the site, and its marker for none.
     *
     * @param  array<array-key, mixed>  $query
     * @return list<string>
     */
    private static function keys(array $query, string $list, string $none): array
    {
        return array_values(array_filter(
            self::values($query, $list),
            static fn (string $key): bool => $key === $none || preg_match(self::KEY, $key) === 1,
        ));
    }

    /**
     * @param  array<string, string|list<string>>  $query
     * @return array<string, string|list<string>>
     */
    private static function ordered(array $query): array
    {
        $order = ['q', ...array_map(static fn (PageFacet $facet): string => $facet->value, PageFacet::cases()), ...array_keys(self::SWITCHES)];

        return array_replace(array_intersect_key(array_fill_keys($order, ''), $query), $query);
    }

    /**
     * @param  array<string, string|list<string>>  $query
     * @return array<string, string|list<string>>
     */
    private static function filled(array $query): array
    {
        return array_filter($query, static fn (string|array $value): bool => $value !== '' && $value !== []);
    }
}
