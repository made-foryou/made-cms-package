<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Exceptions\InvalidPagePath;

/**
 * An address of the site as the route that answers it reads it: the path within its route group and the prefix of that
 * group ("" at the root).
 */
final readonly class AddressOnSite
{
    private function __construct(
        public PagePath $path,
        public string $prefix,
    ) {}

    /**
     * A path, or an http(s) address on the host of the site, with or without www: without its query and anchor,
     * decoded, and without the prefix of the route group it falls under (the longest that fits). Null for an address
     * elsewhere, an anchor, or a path it cannot read.
     */
    public static function of(string $address, SitePrefixes $prefixes): ?self
    {
        $onSite = LinkTarget::from(['url' => $address])?->onSite();

        if ($onSite === null) {
            return null;
        }

        try {
            $path = PagePath::fromString(rawurldecode((string) preg_replace('/[?#].*$/s', '', $onSite)));
        } catch (InvalidPagePath) {
            return null;
        }

        foreach (self::longestFirst($prefixes) as $prefix) {
            if ($path->value === '/'.$prefix || str_starts_with($path->value, '/'.$prefix.'/')) {
                return new self(PagePath::fromString(substr($path->value, strlen($prefix) + 1)), $prefix);
            }
        }

        return new self($path, '');
    }

    /**
     * @return list<string>
     */
    private static function longestFirst(SitePrefixes $prefixes): array
    {
        $named = array_values(array_filter(array_map(static fn (string $prefix): string => mb_strtolower(trim($prefix, '/')), $prefixes->prefixes), static fn (string $prefix): bool => $prefix !== ''));
        usort($named, static fn (string $one, string $other): int => strlen($other) <=> strlen($one));

        return $named;
    }
}
