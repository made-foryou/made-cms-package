<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\NotFoundDoor;
use Made\CmsPackage\Content\Data\NotFoundDoors;
use Made\CmsPackage\Content\Data\NotFoundTally;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\NotFoundPath;

final class ListNotFoundDoors
{
    use AsAction;

    /**
     * The one read of the rated dead doors, for the screen Redirects and for what counts them elsewhere: the doors
     * of the window of RateNotFoundPath that are not ignored and have no page or redirect, each with its visits per
     * source, the urgent, then the most visited first. A door RateNotFoundPath weighs low, where only bots came,
     * stands apart.
     */
    public function handle(): NotFoundDoors
    {
        $since = RateNotFoundPath::since(CarbonImmutable::now());
        $hits = AddressHit::query()->outcome(HitOutcome::NotFound)->since($since)->hitsPerPathAndSource();
        $doors = [];

        foreach (NotFoundPath::query()->listed($since)->get() as $door) {
            $path = PagePath::fromString($door->path);
            $tally = $hits[$path->value] ?? [];

            $doors[] = new NotFoundDoor(
                id: $door->id,
                path: $path,
                severity: RateNotFoundPath::run(new NotFoundTally($path, $tally)),
                hitsPerSource: $tally,
                firstSeenAt: $door->first_seen_at,
                lastSeenAt: $door->last_seen_at,
            );
        }

        usort($doors, static fn (NotFoundDoor $a, NotFoundDoor $b): int => $a->severity->rank() <=> $b->severity->rank()
            ?: $b->hits() <=> $a->hits()
            ?: strcmp($a->path->value, $b->path->value));

        $onlyBots = static fn (NotFoundDoor $door): bool => $door->severity === AttentionSeverity::Low;

        return new NotFoundDoors(
            doors: array_values(array_filter($doors, static fn (NotFoundDoor $door): bool => ! $onlyBots($door))),
            botDoors: array_values(array_filter($doors, $onlyBots)),
        );
    }
}
