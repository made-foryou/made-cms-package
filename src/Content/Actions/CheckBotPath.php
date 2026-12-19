<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Support\ConfiguredStrings;

/**
 * Whether bots look for this address, for software the site does not run. The CMS notes no dead door there, and
 * made-cms:prune removes the ones it noted before. A part of WordPress, a file or folder that starts with a dot and a
 * few tools count anywhere in the address (/blog/wp-login.php, /api/.env), except what a former site may still be
 * linked at (/wp-content/uploads) and what a site may serve (/.well-known). /administrator, a word a page may be
 * called, and what the developer adds in `address_hits.bot_paths` count at the start: the address or one under it.
 */
final class CheckBotPath
{
    use AsAction;

    /**
     * Parts of an address that are software the site does not run, wherever they stand.
     */
    public const array SEGMENTS = [
        'wp-admin',
        'wp-includes',
        'wp-json',
        'wp-content',
        'xmlrpc.php',
        'phpmyadmin',
        'phpunit',
        'cgi-bin',
    ];

    /**
     * Addresses bots look for that count only at the start, as the address or one under it.
     */
    public const array PATHS = [
        '/administrator',
    ];

    /**
     * The files and folders of a site that start with a dot and that a site may serve.
     */
    private const string WELL_KNOWN = '.well-known';

    /**
     * The folder of WordPress, and under it the uploads of a former site, which other sites may still link to.
     */
    private const string CONTENT = 'wp-content';

    private const string UPLOADS = 'uploads';

    public function handle(PagePath $path): bool
    {
        return self::holdsBotSegment($path) || self::startsWithBotPath($path);
    }

    private static function holdsBotSegment(PagePath $path): bool
    {
        $segments = array_values(array_filter(explode('/', $path->value), static fn (string $segment): bool => $segment !== ''));

        foreach ($segments as $index => $segment) {
            if ($segment === self::CONTENT && ($segments[$index + 1] ?? null) === self::UPLOADS) {
                continue;
            }

            if (in_array($segment, self::SEGMENTS, true)
                || (str_starts_with($segment, '.') && $segment !== self::WELL_KNOWN)
                || (str_starts_with($segment, 'wp-') && str_ends_with($segment, '.php'))) {
                return true;
            }
        }

        return false;
    }

    private static function startsWithBotPath(PagePath $path): bool
    {
        foreach (self::paths() as $botPath) {
            if ($path->value === $botPath->value || str_starts_with($path->value, $botPath->value.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<PagePath>
     */
    private static function paths(): array
    {
        $paths = [];

        foreach ([...self::PATHS, ...ConfiguredStrings::of('made-cms-package.address_hits.bot_paths')] as $path) {
            try {
                $path = PagePath::fromString($path);
            } catch (InvalidPagePath) {
                continue;
            }

            if ($path->fits() && ! $path->isHome()) {
                $paths[] = $path;
            }
        }

        return $paths;
    }
}
