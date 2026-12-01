<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Suggestions\RedirectTargetSource;

final readonly class RedirectTargetSources
{
    /**
     * @param  list<RedirectTargetSource>  $sources
     */
    public function __construct(
        public array $sources,
    ) {}
}
