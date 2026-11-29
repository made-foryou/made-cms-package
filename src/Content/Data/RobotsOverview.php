<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What the screen of the sitemap shows of robots.txt: every rule (the developer's first), the rules of the developer
 * that do harm in Google, and robots.txt as robots read it.
 */
final readonly class RobotsOverview
{
    /**
     * @param  list<RobotsRule>  $rules
     * @param  list<RobotsRuleConflict>  $conflicts  of the rules of the developer: those set in the CMS never have one
     */
    public function __construct(
        public array $rules,
        public array $conflicts,
        public string $txt,
    ) {}
}
