<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Redirect;

/**
 * @extends Builder<Redirect>
 */
final class RedirectBuilder extends Builder
{
    public function atPath(PagePath $path): self
    {
        return $this->whereRelation('route', 'path', '=', $path->value);
    }

    /**
     * The redirects that send their visitors on at a moment: without an end, or not past their last day.
     */
    public function active(CarbonImmutable $moment): self
    {
        return $this->where(fn (self $query): self => $query
            ->whereNull('ends_on')
            ->orWhereDate('ends_on', '>=', $moment->toDateString()));
    }

    /**
     * The redirects that sent nobody on since a moment.
     */
    public function notUsedSince(CarbonImmutable $moment): self
    {
        return $this->where(fn (self $query): self => $query
            ->whereNull('last_used_at')
            ->orWhere('last_used_at', '<', $moment));
    }
}
