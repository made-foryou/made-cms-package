<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Routing;

use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Http\Middleware\ResolvePage;

/**
 * The address a redirect sends a visitor to from their request: its destination with the query string of the visitor
 * added (a key the destination holds itself keeps the value of the destination, so a link on a poster keeps its
 * campaign), before its anchor. The parameter of the edit mode only goes along to an address of the site.
 */
final class RedirectLocation
{
    /**
     * Null when the destination is the address the visitor asked for, whatever its query: following it would ask
     * for the same redirect again, for ever.
     */
    public static function of(Request $request, string $destination, bool $onSite): ?string
    {
        [$destination, $fragment] = array_pad(explode('#', $destination, 2), 2, null);
        [$base, $query] = array_pad(explode('?', $destination, 2), 2, null);

        if ($onSite && self::isAsked($request, $base)) {
            return null;
        }

        parse_str($query ?? '', $own);
        $added = http_build_query(array_diff_key($request->query->all(), $own, $onSite ? [] : [ResolvePage::QUERY => true]), '', '&', PHP_QUERY_RFC3986);

        $query = match (true) {
            $added === '' => $query,
            $query === null || $query === '' => $added,
            default => $query.'&'.$added,
        };

        return $base.($query === null ? '' : '?'.$query).($fragment === null ? '' : '#'.$fragment);
    }

    private static function isAsked(Request $request, string $base): bool
    {
        $host = parse_url($base, PHP_URL_HOST);
        $path = parse_url($base, PHP_URL_PATH);

        if (is_string($host) && self::withoutWww($host) !== self::withoutWww($request->getHost())) {
            return false;
        }

        return self::path(is_string($path) ? $path : '/') === self::path($request->getPathInfo());
    }

    private static function path(string $path): ?string
    {
        try {
            return PagePath::fromString(rawurldecode($path))->value;
        } catch (InvalidPagePath) {
            return null;
        }
    }

    private static function withoutWww(string $host): string
    {
        return (string) preg_replace('/^www\./', '', mb_strtolower($host));
    }
}
