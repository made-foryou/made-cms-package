<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AltOverview;
use Made\CmsPackage\Content\Data\AltPanel;
use Made\CmsPackage\Content\Data\AltRoundPlace;
use Made\CmsPackage\Content\Data\AltRow;
use Made\CmsPackage\Content\Data\AltRows;
use Made\CmsPackage\Content\Data\AltSearch;
use Made\CmsPackage\Content\Data\MediaPlace;
use Made\CmsPackage\Content\Data\MediaPlaces;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Models\Media;

final class OpenAltOverview
{
    use AsAction;

    /**
     * The screen Alt-teksten as asked, never refused. The filter is the round: one that counts nothing gives way to
     * the round of the image asked for, else to the first round of work; with no work left and nothing asked there is
     * none, and the screen shows that all is in order. An image that is not there gives way to the first of the round.
     * An image of the round opens at its place ("k van n": in a round of work those done, those passed by and this
     * one, of those done and those left); any other image opens on its own.
     */
    public function handle(AltSearch $search): AltOverview
    {
        $rows = ListAltRows::run();
        $done = min(max(0, $search->done), count($rows->rows));
        $asked = $search->fileId === null ? null : $rows->find($search->fileId);
        $filter = $this->filter($rows, $search->filter, $asked);
        $row = $asked ?? ($filter === null ? null : $rows->inFilter($filter)[0] ?? null);

        return new AltOverview(
            rows: $rows,
            filter: $filter,
            panel: $row === null || $filter === null ? null : $this->panel($rows, $filter, $row, $filter->isWork() ? $done : 0),
            done: $filter?->isWork() === true ? $done : 0,
        );
    }

    private function filter(AltRows $rows, ?AltFilter $asked, ?AltRow $file): ?AltFilter
    {
        if ($asked !== null && $rows->count($asked) > 0) {
            return $asked;
        }

        if ($file !== null) {
            return AltFilter::of($file->standing);
        }

        foreach ([AltFilter::Missing, AltFilter::FileName] as $filter) {
            if ($rows->count($filter) > 0) {
                return $filter;
            }
        }

        return null;
    }

    private function panel(AltRows $rows, AltFilter $filter, AltRow $row, int $done): ?AltPanel
    {
        $media = Media::query()->images()->find($row->id);

        if (! $media instanceof Media) {
            return null;
        }

        $places = ListMediaPlaces::run($media)->places;

        return new AltPanel(
            row: $row,
            places: new MediaPlaces(array_values(array_filter($places, static fn (MediaPlace $place): bool => ! $place->pageDeleted))),
            around: FindTextAroundImage::run($media, $row->pages),
            suggestion: $row->standing === AltStanding::Missing ? SuggestAltText::run($media) : null,
            place: $this->place($rows, $filter, $row, $done),
        );
    }

    private function place(AltRows $rows, AltFilter $filter, AltRow $row, int $done): ?AltRoundPlace
    {
        $round = array_map(static fn (AltRow $image): int => $image->id, $rows->inFilter($filter));
        $index = array_search($row->id, $round, true);

        if ($index === false) {
            return null;
        }

        return new AltRoundPlace(
            position: $done + $index + 1,
            total: $done + count($round),
            done: $done,
            next: $rows->nextInRound($filter, $row->id),
        );
    }
}
