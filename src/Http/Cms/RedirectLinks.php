<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Enums\RedirectFilter;

/**
 * The addresses of the screen Redirects. The filter and what the panel opens live in the address only; the panel is
 * the anchor the browser jumps to, as on the Meta-overzicht and Alt-teksten.
 */
final class RedirectLinks
{
    public const string PANEL = 'made-cms-afwerken';

    public static function screen(
        ?RedirectFilter $filter = null,
        ?int $door = null,
        ?int $redirect = null,
        bool $new = false,
        bool $edit = false,
        bool $panel = false,
    ): string {
        $query = array_filter([
            'filter' => $filter === null || $filter === RedirectFilter::Doors ? null : $filter->value,
            'door' => $door,
            'redirect' => $redirect,
            'edit' => $edit && $redirect !== null ? 1 : null,
            'new' => $new ? 1 : null,
        ], static fn (string|int|null $value): bool => $value !== null);

        return Menu::url(Screen::Redirects)
            .($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986))
            .($panel ? '#'.self::PANEL : '');
    }

    public static function filter(mixed $value): ?RedirectFilter
    {
        return is_string($value) ? RedirectFilter::tryFrom($value) : null;
    }

    public static function store(): string
    {
        return self::route('redirects.store');
    }

    public static function update(int $redirect): string
    {
        return self::route('redirects.update', ['redirect' => $redirect]);
    }

    public static function destroy(int $redirect): string
    {
        return self::route('redirects.destroy', ['redirect' => $redirect]);
    }

    public static function extend(int $redirect): string
    {
        return self::route('redirects.extend', ['redirect' => $redirect]);
    }

    public static function permanent(int $redirect): string
    {
        return self::route('redirects.permanent', ['redirect' => $redirect]);
    }

    public static function flatten(int $redirect): string
    {
        return self::route('redirects.flatten', ['redirect' => $redirect]);
    }

    public static function forward(int $door): string
    {
        return self::route('redirects.doors.forward', ['door' => $door]);
    }

    public static function ignore(int $door): string
    {
        return self::route('redirects.doors.ignore', ['door' => $door]);
    }

    public static function restore(int $door): string
    {
        return self::route('redirects.doors.restore', ['door' => $door]);
    }

    /**
     * @param  array<string, int>  $parameters
     */
    private static function route(string $name, array $parameters = []): string
    {
        return request()->getBaseUrl().route('made-cms-package.'.$name, $parameters, false);
    }
}
