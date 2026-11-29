<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\RobotsRuleConflictReason;

/**
 * A rule of robots.txt that does harm, why, and the pages (by name) and addresses it keeps Google away from.
 */
final readonly class RobotsRuleConflict
{
    /**
     * @param  list<string>  $pages  the names of the pages, in the order of their addresses
     * @param  list<string>  $paths  the addresses of those pages, or of the files of the site, with the prefix of a group
     */
    public function __construct(
        public RobotsRule $rule,
        public RobotsRuleConflictReason $reason,
        public array $pages = [],
        public array $paths = [],
    ) {}
}
