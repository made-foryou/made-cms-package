<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\RobotsRule;
use Made\CmsPackage\Content\Data\RobotsRuleConflict;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\RobotsRuleConflictReason;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Sitemap\RobotsPattern;

final class FindRobotsRuleConflicts
{
    use AsAction;

    public function __construct(
        private readonly SitePrefixes $prefixes,
    ) {}

    /**
     * The one place for the guard rails of robots.txt: a rule Googlebot follows (for every robot or for Googlebot) may
     * not keep it away from the whole site, from a page (in any status, in any route group: a page leaves Google by
     * its switch, which Google has to read) or from the sitemap and robots.txt. A rule for another robot may keep that
     * robot away from anything. The pages are read once, and only when a rule concerns Google.
     *
     * @param  list<RobotsRule>  $rules
     * @return list<RobotsRuleConflict> a conflict per rule that has one, in the order of the rules
     */
    public function handle(array $rules): array
    {
        $prefixes = $this->prefixes->prefixes === [] ? [''] : $this->prefixes->prefixes;
        $addresses = null;
        $conflicts = [];

        foreach ($rules as $rule) {
            if (! $rule->concernsGoogle()) {
                continue;
            }

            $addresses ??= self::addresses($prefixes);
            $conflict = self::conflict($rule, $addresses, $prefixes);

            if ($conflict !== null) {
                $conflicts[] = $conflict;
            }
        }

        return $conflicts;
    }

    /**
     * @param  array<string, array{id: int, name: string}>  $addresses  every page by its address, in every route group
     * @param  list<string>  $prefixes
     */
    private static function conflict(RobotsRule $rule, array $addresses, array $prefixes): ?RobotsRuleConflict
    {
        if ((new RobotsPattern($rule->path))->matchesEverything()) {
            return new RobotsRuleConflict($rule, RobotsRuleConflictReason::WholeSite);
        }

        $hit = array_filter($addresses, $rule->matches(...), ARRAY_FILTER_USE_KEY);

        if ($hit !== []) {
            // A page in more than one route group is named once.
            $names = array_column(array_reverse($hit), 'name', 'id');

            return new RobotsRuleConflict($rule, RobotsRuleConflictReason::Pages, array_values(array_reverse($names, true)), array_keys($hit));
        }

        $files = [
            ...array_map(static fn (string $prefix): string => SitePrefixes::path($prefix, 'sitemap.xml'), $prefixes),
            '/robots.txt',
        ];
        $blocked = array_values(array_filter($files, $rule->matches(...)));

        return $blocked === [] ? null : new RobotsRuleConflict($rule, RobotsRuleConflictReason::SiteFiles, paths: $blocked);
    }

    /**
     * Every page with an address by that address, in every route group, sorted by address.
     *
     * @param  list<string>  $prefixes
     * @return array<string, array{id: int, name: string}>
     */
    private static function addresses(array $prefixes): array
    {
        $addresses = [];

        foreach (Page::query()->forAddresses()->get() as $page) {
            if ($page->route === null) {
                continue;
            }

            foreach ($prefixes as $prefix) {
                $addresses[SitePrefixes::path($prefix, $page->route->path)] = ['id' => $page->id, 'name' => $page->title];
            }
        }

        ksort($addresses, SORT_STRING);

        return $addresses;
    }
}
