<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\AltFilter;

/**
 * Every image with how its alt text stands (ListAltRows), in the order of the priority.
 */
final readonly class AltRows
{
    /**
     * @param  list<AltRow>  $rows  in the order of the priority
     */
    public function __construct(
        public array $rows = [],
    ) {}

    public function find(int $id): ?AltRow
    {
        foreach ($this->rows as $row) {
            if ($row->id === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * The round of a filter: its images in the order of the priority.
     *
     * @return list<AltRow>
     */
    public function inFilter(AltFilter $filter): array
    {
        return array_values(array_filter($this->rows, $filter->matches(...)));
    }

    public function count(AltFilter $filter): int
    {
        return count($this->inFilter($filter));
    }

    /**
     * The images that are work: without an alt text, or with only the file name.
     */
    public function work(): int
    {
        return $this->count(AltFilter::Missing) + $this->count(AltFilter::FileName);
    }

    /**
     * The first image of the round after an image in the order of the priority, also when that image left the round
     * (it was saved in order), or null at the end.
     */
    public function nextInRound(AltFilter $filter, int $after): ?int
    {
        $passed = $this->find($after) === null;

        foreach ($this->rows as $row) {
            if ($passed && $filter->matches($row)) {
                return $row->id;
            }

            $passed = $passed || $row->id === $after;
        }

        return null;
    }

    /**
     * The images described last, with an alt text or decorative: "Wil je er een nakijken?".
     *
     * @return list<AltRow>
     */
    public function lastDescribed(int $limit): array
    {
        $described = array_values(array_filter($this->rows, static fn (AltRow $row): bool => ! $row->standing->needsWork()));

        usort($described, static fn (AltRow $a, AltRow $b): int => ($b->describedAt?->getTimestamp() ?? 0) <=> ($a->describedAt?->getTimestamp() ?? 0)
            ?: $b->id <=> $a->id);

        return array_slice($described, 0, $limit);
    }
}
