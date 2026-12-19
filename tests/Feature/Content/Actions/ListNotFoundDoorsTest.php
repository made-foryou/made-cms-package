<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\ListNotFoundDoors;
use Made\CmsPackage\Content\Data\NotFoundDoor;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
});

function notFoundHit(string $path, VisitSource $source, int $hits, int $daysAgo = 2): void
{
    AddressHit::factory()->at($path)->outcome(HitOutcome::NotFound)->daysAgo($daysAgo)->from($source, '')->hits($hits)->create();
}

/**
 * @param  list<NotFoundDoor>  $doors
 * @return list<array{string, AttentionSeverity, int}>
 */
function doorsAsRows(array $doors): array
{
    return array_map(static fn (NotFoundDoor $door): array => [$door->path->value, $door->severity, $door->hits()], $doors);
}

it('lists the dead doors of the window, the urgent and the most visited first, and those only bots tried apart', function (): void {
    NotFoundPath::factory()->at('/contact.html')->create();
    notFoundHit('/contact.html', VisitSource::Google, 2);
    notFoundHit('/contact.html', VisitSource::Direct, 3);
    NotFoundPath::factory()->at('/teams/heren-3')->create();
    notFoundHit('/teams/heren-3', VisitSource::Direct, 6);
    notFoundHit('/teams/heren-3', VisitSource::Direct, 20, daysAgo: 40);
    NotFoundPath::factory()->at('/oude-route')->create();
    notFoundHit('/oude-route', VisitSource::Googlebot, 1);
    notFoundHit('/oude-route', VisitSource::Bot, 9);
    NotFoundPath::factory()->at('/oude-feed')->create();
    notFoundHit('/oude-feed', VisitSource::Bot, 31);
    NotFoundPath::factory()->at('/random-xyz.php')->create();
    notFoundHit('/random-xyz.php', VisitSource::Bot, 2);

    $doors = ListNotFoundDoors::run();

    expect(doorsAsRows($doors->doors))->toBe([
        ['/oude-route', AttentionSeverity::High, 10],
        ['/contact.html', AttentionSeverity::High, 5],
        ['/teams/heren-3', AttentionSeverity::Medium, 6],
    ])->and(doorsAsRows($doors->botDoors))->toBe([
        ['/oude-feed', AttentionSeverity::Low, 31],
        ['/random-xyz.php', AttentionSeverity::Low, 2],
    ])->and($doors->doors[0]->suggestion)->toBeNull();
});

it('leaves out the ignored doors, the doors of before the window and the addresses with a page', function (): void {
    NotFoundPath::factory()->at('/genegeerd')->ignoredAt(CarbonImmutable::parse('2026-11-02 10:00:00'))->create();
    NotFoundPath::factory()->at('/te-oud')->seen(CarbonImmutable::parse('2026-10-01 09:00:00'), CarbonImmutable::parse('2026-10-29 23:59:59'))->create();
    NotFoundPath::factory()->at('/jeugd')->create();
    Page::factory()->at('/jeugd')->create();

    $doors = ListNotFoundDoors::run();

    expect($doors->doors)->toBe([])
        ->and($doors->botDoors)->toBe([]);
});
