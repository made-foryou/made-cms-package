<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\AddRobotsRule;
use Made\CmsPackage\Content\Exceptions\RobotsRuleRefused;
use Made\CmsPackage\Http\Requests\Content\StoreRobotsRuleRequest;
use Made\CmsPackage\Http\Responses\SitemapRedirect;

/**
 * "Regel toevoegen": a Disallow rule of robots.txt, after those of the developer. A refusal goes back under the path.
 */
final class StoreRobotsRuleController
{
    public function __invoke(StoreRobotsRuleRequest $request): RedirectResponse
    {
        try {
            $rule = AddRobotsRule::run($request->toData());
        } catch (RobotsRuleRefused $refusal) {
            $request->rejectWith('path', $refusal->reason());
        }

        return SitemapRedirect::robots($request->group(), 'added', $rule->path);
    }
}
