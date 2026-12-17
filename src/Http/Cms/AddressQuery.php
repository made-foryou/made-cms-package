<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * Reading and writing the address of a screen that searches and filters (PagesAddress, NewsAddress): what a value in
 * the address may be, and what an address holds. A screen never refuses its address, so whatever does not fit is left
 * out here and never an error.
 */
final class AddressQuery
{
    /**
     * The most of a typed name an address carries back.
     */
    private const int MAX_NAME = 255;

    /**
     * The text of a key without the spaces around it, at most a number of characters; empty for anything else.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function text(array $query, string $key, int $max): string
    {
        $text = $query[$key] ?? null;

        return is_string($text) ? mb_substr(trim($text), 0, $max) : '';
    }

    /**
     * Whether a switch is on: `1`, `true`, `on` or `yes`; anything else is off.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function isOn(array $query, string $key): bool
    {
        return filter_var($query[$key] ?? null, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === true;
    }

    /**
     * The values of a key that are strings, each once: a single value as a list of one, a nested list left out.
     *
     * @param  array<array-key, mixed>  $query
     * @return list<string>
     */
    public static function values(array $query, string $key): array
    {
        $value = $query[$key] ?? [];

        return array_values(array_unique(array_filter(is_array($value) ? $value : [$value], is_string(...))));
    }

    /**
     * The id under a key: a whole number of digits only, above zero; null for anything else.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function id(array $query, string $key): ?int
    {
        $id = $query[$key] ?? null;

        return is_string($id) && ctype_digit($id) && (int) $id > 0 ? (int) $id : null;
    }

    /**
     * How many rows a list in rounds shows (`shown`): a whole number of rounds, at most $most; anything else is one
     * round.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function shown(array $query, int $round, int $most): int
    {
        $shown = $query['shown'] ?? null;
        $number = is_string($shown) && preg_match('/^[1-9][0-9]{0,5}$/', $shown) === 1 ? (int) $shown : 0;

        return $number >= $round && $number <= $most && $number % $round === 0 ? $number : $round;
    }

    /**
     * The question of a card whose new name another one has, on the screens Tags and Categorieën
     * (`?merge={id}&into={other}&name={typed}`): the one that would go, the name typed and the one that has it. No
     * question without a name, or into itself.
     *
     * @param  array<array-key, mixed>  $query
     * @return array{id: int, name: string, into: int}|null
     */
    public static function mergeQuestion(array $query): ?array
    {
        $id = self::id($query, 'merge');
        $into = self::id($query, 'into');
        $name = self::text($query, 'name', self::MAX_NAME);

        return $id === null || $into === null || $name === '' || $id === $into ? null : ['id' => $id, 'name' => $name, 'into' => $into];
    }

    /**
     * Only what holds something: an empty text or list has no place in an address.
     *
     * @param  array<string, string|list<string>>  $query
     * @return array<string, string|list<string>>
     */
    public static function filled(array $query): array
    {
        return array_filter($query, static fn (string|array $value): bool => $value !== '' && $value !== []);
    }
}
