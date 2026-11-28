<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Cms\SitemapLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Weghalen" of a rule of robots.txt set in the CMS, with the route group the screen showed (groep).
 */
final class DestroyRobotsRuleRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function group(): string
    {
        return SitemapLinks::group($this->input('groep'));
    }
}
