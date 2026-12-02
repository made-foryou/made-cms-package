<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Access\Models\SiteVersion;

/**
 * @extends Builder<SiteVersion>
 */
final class SiteVersionBuilder extends Builder
{
    public function version(string $version): self
    {
        return $this->where('version', $version);
    }
}
