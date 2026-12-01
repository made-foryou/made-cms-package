<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;

/**
 * Reads the counts of the addresses: narrow them down with the scopes, then sum them with the methods that end in hits
 * or ask the last day. A day is a date in the timezone of the app.
 *
 * @extends Builder<AddressHit>
 */
final class AddressHitBuilder extends Builder
{
    /**
     * The counts of an address, in the route group with this prefix ("" at the root), or in every group without one.
     */
    public function at(PagePath $path, ?string $prefix = null): self
    {
        return $this->where('path', $path->value)
            ->when($prefix !== null, fn (self $query): self => $query->where('prefix', $prefix));
    }

    /**
     * The counts of several addresses, in every route group.
     *
     * @param  list<PagePath>  $paths
     */
    public function atPaths(array $paths): self
    {
        return $this->whereIn('path', array_map(static fn (PagePath $path): string => $path->value, $paths));
    }

    /**
     * The counts of every address in the route group with this prefix ("" at the root).
     */
    public function inGroup(string $prefix): self
    {
        return $this->where('prefix', $prefix);
    }

    /**
     * The counts of the day of the moment and the days after it.
     */
    public function since(CarbonImmutable $day): self
    {
        return $this->where('day', '>=', $day->toDateString());
    }

    /**
     * The counts of the days before the day of the moment.
     */
    public function before(CarbonImmutable $day): self
    {
        return $this->where('day', '<', $day->toDateString());
    }

    public function outcome(HitOutcome ...$outcomes): self
    {
        return $this->whereIn('outcome', array_map(static fn (HitOutcome $outcome): string => $outcome->value, $outcomes));
    }

    public function from(VisitSource ...$sources): self
    {
        return $this->whereIn('source', array_map(static fn (VisitSource $source): string => $source->value, $sources));
    }

    public function fromPeople(): self
    {
        return $this->from(...VisitSource::people());
    }

    public function fromCrawlers(): self
    {
        return $this->from(...VisitSource::crawlers());
    }

    public function totalHits(): int
    {
        return (int) $this->clone()->reorder()->toBase()->sum('hits');
    }

    /**
     * The visits per source, by the value of the source, the most first.
     *
     * @return array<string, int>
     */
    public function hitsPerSource(): array
    {
        return $this->hitsPer('source');
    }

    /**
     * The visits per page of the site that linked here, by its address, the most first.
     *
     * @return array<string, int>
     */
    public function hitsPerReferrer(): array
    {
        return $this->clone()->where('referrer_path', '!=', '')->hitsPer('referrer_path');
    }

    /**
     * The visits per address, the most first.
     *
     * @return array<string, int>
     */
    public function hitsPerPath(): array
    {
        return $this->hitsPer('path');
    }

    /**
     * The visits per address and per source, in every route group and on every day together, by the path and then the
     * value of the source.
     *
     * @return array<string, array<string, int>>
     */
    public function hitsPerPathAndSource(): array
    {
        return $this->hitsPerPathAnd('source');
    }

    /**
     * The visits per address and per day (Y-m-d), in every route group together, by the path and then the day.
     *
     * @return array<string, array<string, int>>
     */
    public function hitsPerPathAndDay(): array
    {
        return $this->hitsPerPathAnd('day');
    }

    /**
     * The last day with a count, or null when nothing was counted.
     */
    public function lastDay(): ?CarbonImmutable
    {
        $day = $this->clone()->reorder()->toBase()->max('day');

        return is_string($day) ? CarbonImmutable::parse($day)->startOfDay() : null;
    }

    /**
     * The oldest day with a count still kept, or null when nothing is counted: since when the counts tell anything.
     */
    public function firstDay(): ?CarbonImmutable
    {
        $day = $this->clone()->reorder()->toBase()->min('day');

        return is_string($day) ? CarbonImmutable::parse($day)->startOfDay() : null;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function hitsPerPathAnd(string $column): array
    {
        $hits = [];
        $rows = $this->clone()->reorder()->toBase()
            ->select(['path', $column])
            ->selectRaw('sum(hits) as aggregate')
            ->groupBy('path', $column)
            ->orderBy('path')
            ->orderBy($column)
            ->get();

        foreach ($rows as $row) {
            $key = (string) $row->{$column};
            $hits[(string) $row->path][$column === 'day' ? substr($key, 0, 10) : $key] = (int) $row->aggregate;
        }

        return $hits;
    }

    /**
     * @return array<string, int>
     */
    private function hitsPer(string $column): array
    {
        $hits = [];
        $rows = $this->clone()->reorder()->toBase()
            ->select($column)
            ->selectRaw('sum(hits) as aggregate')
            ->groupBy($column)
            ->orderByDesc('aggregate')
            ->orderBy($column)
            ->get();

        foreach ($rows as $row) {
            $hits[(string) $row->{$column}] = (int) $row->aggregate;
        }

        return $hits;
    }
}
