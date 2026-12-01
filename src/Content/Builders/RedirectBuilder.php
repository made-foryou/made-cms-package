<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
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
     * @param  list<PagePath>  $paths
     */
    public function atPaths(array $paths): self
    {
        return $this->whereHas('route', static fn (Builder $route): Builder => $route->whereIn('path', array_map(static fn (PagePath $path): string => $path->value, $paths)));
    }

    /**
     * The redirects that send their visitors to a destination, or to any of several.
     */
    public function pointingAt(Link $link, Link ...$others): self
    {
        return $this->whereIn('link_id', array_map(static fn (Link $each): int => $each->id, [$link, ...$others]));
    }

    /**
     * The redirects at an address a page had: it moved away from it or was removed.
     */
    public function fromPage(Page $page): self
    {
        return $this->where('from_page_id', $page->id);
    }

    public function ofOrigin(RedirectOrigin $origin): self
    {
        return $this->where('origin', $origin);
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
     * The redirects nobody used since a moment: used before it, or never used and made before it. A redirect made
     * after the moment had no chance yet ("Redirects die een jaar niet gebruikt zijn", design 9.5).
     */
    public function idleSince(CarbonImmutable $moment): self
    {
        return $this->where(fn (self $query): self => $query
            ->where('last_used_at', '<', $moment)
            ->orWhere(fn (self $never): self => $never->whereNull('last_used_at')->where('created_at', '<', $moment)));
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
