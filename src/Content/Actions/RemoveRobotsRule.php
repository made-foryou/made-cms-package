<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\SitemapReason;
use Made\CmsPackage\Content\Enums\SitemapCause;
use Made\CmsPackage\Content\Events\RobotsRuleRemoved;
use Made\CmsPackage\Content\Models\CmsRobotsRule;

final class RemoveRobotsRule
{
    use AsAction;

    /**
     * Takes a rule set in the CMS out of robots.txt. A page that came under its path later is in the sitemap again:
     * the sitemaps are built again at once, because the screen that comes back reads them.
     */
    public function handle(CmsRobotsRule $rule, ?int $editorId = null): void
    {
        $rule->delete();

        RobotsRuleRemoved::dispatch($rule);
        BuildSitemaps::run(new SitemapReason(SitemapCause::Robots, editorId: $editorId));
    }
}
