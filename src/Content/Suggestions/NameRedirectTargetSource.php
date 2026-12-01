<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;

/**
 * A published page with the name of the address: its last part without the extension of a former site
 * (`/contact.html`, `/lid-worden/index.php`), in letters and numbers only. Else a page whose name looks like it: its
 * letters differ in at most a fifth, and the numbers of both addresses are the same, so Merwestad 3 never becomes
 * Merwestad 1. The home page has no name to match.
 */
final readonly class NameRedirectTargetSource implements RedirectTargetSource
{
    /** The shortest name in letters that may look like another. */
    public const int SHORTEST = 4;

    private const string EXTENSION = '~\.(html?|php\d?|aspx?|jsp|cfm|shtml)$~';

    public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
    {
        $name = self::name($path);

        if ($name === '') {
            return null;
        }

        $letters = self::letters($name);
        $numbers = self::numbers($path->value);
        $similar = null;
        $closest = PHP_INT_MAX;

        foreach ($context->pages as $page) {
            if ($page->path === null || $page->path->isHome() || $page->path->value === $path->value) {
                continue;
            }

            $own = self::key(self::name($page->path));

            if ($own === self::key($name)) {
                return new RedirectSuggestion(RedirectSuggestionReason::SameName, page: $page);
            }

            $distance = $this->distance($letters, self::letters($own));

            if ($distance < $closest && self::numbers($page->path->value) === $numbers) {
                $similar = $page;
                $closest = $distance;
            }
        }

        return $similar instanceof PageNode ? new RedirectSuggestion(RedirectSuggestionReason::SimilarName, page: $similar) : null;
    }

    /**
     * The distance of two names in letters, or PHP_INT_MAX when they are too short or differ in more than a fifth.
     */
    private function distance(string $one, string $other): int
    {
        $longest = max(strlen($one), strlen($other));

        if (min(strlen($one), strlen($other)) < self::SHORTEST || $longest > 255) {
            return PHP_INT_MAX;
        }

        $distance = levenshtein($one, $other);

        return $distance <= max(1, intdiv($longest, 5)) ? $distance : PHP_INT_MAX;
    }

    /**
     * The last part of an address without the extension of a former site, or the part above an index page.
     */
    private static function name(PagePath $path): string
    {
        $parts = explode('/', trim($path->value, '/'));
        $name = (string) preg_replace(self::EXTENSION, '', (string) array_pop($parts));

        if (in_array($name, ['index', 'default'], true)) {
            $name = (string) array_pop($parts);
        }

        return $name;
    }

    private static function key(string $name): string
    {
        return (string) preg_replace('~[^a-z0-9]~', '', Str::lower(Str::ascii($name)));
    }

    private static function letters(string $name): string
    {
        return (string) preg_replace('~[^a-z]~', '', self::key($name));
    }

    private static function numbers(string $path): string
    {
        return (string) preg_replace('~\D~', '', $path);
    }
}
