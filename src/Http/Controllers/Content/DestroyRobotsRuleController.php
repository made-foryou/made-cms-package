<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\RemoveRobotsRule;
use Made\CmsPackage\Content\Models\CmsRobotsRule;
use Made\CmsPackage\Http\Requests\Content\DestroyRobotsRuleRequest;
use Made\CmsPackage\Http\Responses\SitemapRedirect;

/**
 * "Weghalen": takes a rule set in the CMS out of robots.txt.
 */
final class DestroyRobotsRuleController
{
    public function __invoke(DestroyRobotsRuleRequest $request, CmsRobotsRule $rule): RedirectResponse
    {
        RemoveRobotsRule::run($rule, $request->editorId());

        return SitemapRedirect::robots($request->group(), 'removed', $rule->path);
    }
}
