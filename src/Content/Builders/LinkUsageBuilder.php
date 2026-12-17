<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

/**
 * @extends Builder<LinkUsage>
 */
final class LinkUsageBuilder extends Builder
{
    /**
     * The places on a page, in both its versions, also when the page is deleted.
     */
    public function onPage(Page|int $page): self
    {
        return $this->where('page_id', $page instanceof Page ? $page->id : $page);
    }

    /**
     * The places of a destination, on every page and in both versions.
     */
    public function ofLink(Link $link, Link ...$others): self
    {
        return $this->whereIn('link_id', array_map(static fn (Link $each): int => $each->id, [$link, ...$others]));
    }

    /**
     * The places on a page outside the bin, in either version: the ones an editor can still see.
     */
    public function outsideBin(): self
    {
        return $this->whereIn('page_id', Page::query()->select('id'));
    }

    /**
     * The places these rows hold with their destination, one in the draft and in the published version once; a place
     * that links elsewhere in each version counts for both destinations.
     *
     * @return list<array{link: int, page: int}>
     */
    public function placesPerDestination(): array
    {
        $rows = $this->clone()->select(['link_id', 'page_id', 'strip_id', 'field'])->distinct()
            ->orderBy('page_id')->orderBy('link_id')->orderBy('strip_id')->orderBy('field')
            ->get();

        return array_values($rows->map(static fn (LinkUsage $usage): array => ['link' => $usage->link_id, 'page' => $usage->page_id])->all());
    }

    /**
     * The places that link to a document of the media library, with their destination.
     */
    public function toFiles(): self
    {
        return $this->with('link')->whereHas('link', static function (LinkBuilder $link): void {
            $link->whereNotNull('media_id');
        });
    }

    /**
     * With the destination of every place and the page of that, also a page in the bin, so whether a visitor reaches
     * it can be told without another query (LinkStanding).
     */
    public function withDestinations(): self
    {
        return $this->with(['link.page' => static function (BelongsTo $page): void {
            $page->withTrashed();
        }]);
    }

    /**
     * The places these rows hold: a place in the draft and in the published version counts once.
     */
    public function placeCount(): int
    {
        return $this->getQuery()->newQuery()
            ->fromSub($this->clone()->select(['page_id', 'strip_id', 'field'])->distinct(), 'places')
            ->count();
    }
}
