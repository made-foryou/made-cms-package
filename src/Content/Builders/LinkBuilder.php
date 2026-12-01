<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;

/**
 * @extends Builder<Link>
 */
final class LinkBuilder extends Builder
{
    /**
     * The destination with this key (LinkTarget::key()).
     */
    public function withKey(string $key): self
    {
        return $this->where('target_key', $key);
    }

    public function ofKind(LinkKind $kind): self
    {
        return $this->where('kind', $kind);
    }
}
