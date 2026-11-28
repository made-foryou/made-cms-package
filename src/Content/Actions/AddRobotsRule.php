<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\NewRobotsRule;
use Made\CmsPackage\Content\Data\RobotsRule;
use Made\CmsPackage\Content\Data\RobotsRuleConflict;
use Made\CmsPackage\Content\Data\SitemapReason;
use Made\CmsPackage\Content\Enums\RobotsRuleConflictReason;
use Made\CmsPackage\Content\Enums\RobotsRuleOrigin;
use Made\CmsPackage\Content\Enums\SitemapCause;
use Made\CmsPackage\Content\Events\RobotsRuleAdded;
use Made\CmsPackage\Content\Models\CmsRobotsRule;

final class AddRobotsRule
{
    use AsAction;

    /**
     * The other addresses of the pages a refusal names; the rest are dots.
     */
    public const int NAMED_PATHS = 3;

    /**
     * Adds a Disallow rule to robots.txt, after the rules of the developer. It refuses, keyed by `path`, a rule that is
     * there already (the same robot, whatever its capitals, and the same path) and a rule that does harm in Google
     * (FindRobotsRuleConflicts). robots.txt shows it at once; the sitemaps are built again at once too, because the
     * screen that comes back reads them.
     *
     * @throws ValidationException
     */
    public function handle(NewRobotsRule $new): CmsRobotsRule
    {
        $rule = new RobotsRule(trim($new->userAgent), trim($new->path), RobotsRuleOrigin::Cms);

        if (array_any(ListRobotsRules::run(), static fn (RobotsRule $there): bool => strcasecmp($there->userAgent, $rule->userAgent) === 0 && $there->path === $rule->path)) {
            throw ValidationException::withMessages(['path' => self::text('duplicate')]);
        }

        $conflict = FindRobotsRuleConflicts::run([$rule])[0] ?? null;

        if ($conflict !== null) {
            throw ValidationException::withMessages(['path' => self::refusal($conflict)]);
        }

        $note = Str::squish((string) $new->note);
        $stored = CmsRobotsRule::query()->create([
            'user_agent' => $rule->userAgent,
            'path' => $rule->path,
            'note' => $note === '' ? null : $note,
            'created_by' => $new->editorId,
        ]);

        RobotsRuleAdded::dispatch($stored);
        BuildSitemaps::run(new SitemapReason(SitemapCause::Robots, editorId: $new->editorId));

        return $stored;
    }

    private static function refusal(RobotsRuleConflict $conflict): string
    {
        return match ($conflict->reason) {
            RobotsRuleConflictReason::WholeSite => self::text('whole_site'),
            RobotsRuleConflictReason::SiteFiles => self::text('site_files', ['files' => implode(' '.self::text('and').' ', $conflict->paths)]),
            RobotsRuleConflictReason::Pages => count($conflict->pages) === 1
                ? self::text('page', ['page' => $conflict->pages[0], 'path' => $conflict->paths[0]])
                : trans_choice('made-cms-package::sitemap.refused.pages', count($conflict->pages) - 1, [
                    'page' => $conflict->pages[0],
                    'count' => count($conflict->pages) - 1,
                    'paths' => self::otherPaths($conflict->paths),
                ]),
        };
    }

    /**
     * The addresses after the first, up to NAMED_PATHS, and the dots for the rest.
     *
     * @param  list<string>  $paths
     */
    private static function otherPaths(array $paths): string
    {
        $others = array_slice($paths, 1);
        $named = array_slice($others, 0, self::NAMED_PATHS);

        return implode(', ', count($others) > count($named) ? [...$named, '…'] : $named);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::sitemap.refused.'.$key, $replace);
    }
}
