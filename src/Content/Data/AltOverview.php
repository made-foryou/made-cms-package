<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\AltFilter;

/**
 * The screen Alt-teksten (OpenAltOverview): every image with how its alt text stands, the round the editor goes
 * through (null when nothing is work and nothing was asked: the finished card), the image open in it and the images
 * put in order this round.
 */
final readonly class AltOverview
{
    public function __construct(
        public AltRows $rows,
        public ?AltFilter $filter,
        public ?AltPanel $panel,
        public int $done,
    ) {}

    public function count(AltFilter $filter): int
    {
        return $this->rows->count($filter);
    }

    /**
     * Whether every image has an alt text or is decorative, and there is at least one image.
     */
    public function finished(): bool
    {
        return $this->rows->rows !== [] && $this->rows->work() === 0;
    }

    /**
     * The filters the screen offers: while there is work, the rounds of work; once all is in order, the rounds to look
     * over; each while it counts an image, the round open now too, and all.
     *
     * @return list<AltFilter>
     */
    public function offered(): array
    {
        $phase = $this->rows->work() > 0
            ? [AltFilter::Missing, AltFilter::FileName]
            : [AltFilter::Described, AltFilter::Decorative];

        return array_values(array_filter(
            AltFilter::cases(),
            fn (AltFilter $filter): bool => $this->count($filter) > 0
                && ($filter === AltFilter::All || $filter === $this->filter || in_array($filter, $phase, true)),
        ));
    }

    /**
     * The images after the open one in its round, at most $limit: "Hierna".
     *
     * @return list<AltRow>
     */
    public function next(int $limit): array
    {
        if ($this->filter === null || $this->panel === null) {
            return [];
        }

        $round = $this->rows->inFilter($this->filter);
        $ids = array_map(static fn (AltRow $row): int => $row->id, $round);
        $index = array_search($this->panel->row->id, $ids, true);

        return array_slice($round, $index === false ? 0 : $index + 1, $limit);
    }

    /**
     * The images in the round after the open one: "Nog 9".
     */
    public function left(): int
    {
        return count($this->next(PHP_INT_MAX));
    }
}
