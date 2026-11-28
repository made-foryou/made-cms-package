<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Models\CmsRobotsRule;

/**
 * @extends Builder<CmsRobotsRule>
 */
final class CmsRobotsRuleBuilder extends Builder
{
    /**
     * The rules in the order they were set, the order robots.txt writes them in.
     */
    public function inOrder(): self
    {
        return $this->orderBy('id');
    }
}
