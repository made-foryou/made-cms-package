<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\PruneAddressHits;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\NotFoundPath;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
});

it('removes the counts older than the kept days and says how many', function (): void {
    AddressHit::factory()->daysAgo(91)->create();
    AddressHit::factory()->daysAgo(120)->at('/ander-adres')->create();
    $kept = AddressHit::factory()->daysAgo(90)->create();

    $pruned = PruneAddressHits::run();

    expect($pruned->hits)->toBe(2)
        ->and(AddressHit::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('forgets a dead door no one tried within the kept days, but keeps one that is ignored', function (): void {
    NotFoundPath::factory()->at('/oud')->seen(CarbonImmutable::parse('2026-08-01 10:00:00'), CarbonImmutable::parse('2026-08-29 23:59:59'))->create();
    NotFoundPath::factory()->at('/net-op-tijd')->seen(CarbonImmutable::parse('2026-08-30 00:00:00'))->create();
    NotFoundPath::factory()->at('/oude-agenda')->seen(CarbonImmutable::parse('2026-05-01 10:00:00'))->ignoredAt(CarbonImmutable::parse('2026-05-02 10:00:00'))->create();

    $pruned = PruneAddressHits::run();

    expect($pruned->paths)->toBe(1)
        ->and(NotFoundPath::query()->orderBy('path')->pluck('path')->all())->toBe(['/net-op-tijd', '/oude-agenda']);
});

it('follows the kept days of config', function (): void {
    config(['made-cms-package.address_hits.keep_days' => 45]);
    AddressHit::factory()->daysAgo(46)->create();
    AddressHit::factory()->daysAgo(45)->at('/ander-adres')->create();

    expect(PruneAddressHits::run()->hits)->toBe(1)
        ->and(AddressHit::query()->pluck('path')->all())->toBe(['/ander-adres']);
});

it('keeps at least the 30 days the screens look back on', function (): void {
    AddressHit::factory()->daysAgo(31)->create();
    AddressHit::factory()->daysAgo(30)->at('/ander-adres')->create();

    expect(PruneAddressHits::run(1)->hits)->toBe(1)
        ->and(AddressHit::query()->pluck('path')->all())->toBe(['/ander-adres']);
});

it('removes the dead doors at an address bots look for, also the ignored ones, with their visits of a dead door', function (): void {
    NotFoundPath::factory()->at('/wp-admin')->create();
    NotFoundPath::factory()->at('/blog/wp-login.php')->ignoredAt(CarbonImmutable::parse('2026-11-02 10:00:00'))->create();
    NotFoundPath::factory()->at('/api/.env')->create();
    NotFoundPath::factory()->at('/wp-content/uploads/2024/05/foto.jpg')->create();
    NotFoundPath::factory()->at('/lid-worden-oud')->create();
    $hit = static fn (string $path, HitOutcome $outcome) => AddressHit::factory()->at($path)->outcome($outcome)->daysAgo(2)->from(VisitSource::Bot)->create();
    $hit('/wp-admin', HitOutcome::NotFound);
    $hit('/blog/wp-login.php', HitOutcome::NotFound);
    $hit('/wp-admin', HitOutcome::Redirected);
    $hit('/wp-content/uploads/2024/05/foto.jpg', HitOutcome::NotFound);
    $hit('/lid-worden-oud', HitOutcome::NotFound);

    $pruned = PruneAddressHits::run();

    expect($pruned->botPaths)->toBe(3)
        ->and($pruned->paths)->toBe(0)
        ->and($pruned->hits)->toBe(0)
        ->and(NotFoundPath::query()->orderBy('path')->pluck('path')->all())->toBe(['/lid-worden-oud', '/wp-content/uploads/2024/05/foto.jpg'])
        ->and(AddressHit::query()->orderBy('id')->get()->map(static fn (AddressHit $hit): string => $hit->outcome->value.' '.$hit->path)->all())->toBe([
            'redirected /wp-admin',
            'not_found /wp-content/uploads/2024/05/foto.jpg',
            'not_found /lid-worden-oud',
        ]);
});

it('removes the dead doors at an address the developer adds to the bot addresses later', function (): void {
    NotFoundPath::factory()->at('/joomla/index.php')->create();
    NotFoundPath::factory()->at('/oud/joomla')->create();
    config(['made-cms-package.address_hits.bot_paths' => ['/joomla']]);

    expect(PruneAddressHits::run()->botPaths)->toBe(1)
        ->and(NotFoundPath::query()->pluck('path')->all())->toBe(['/oud/joomla']);
});

it('removes many dead doors at addresses bots look for in parts', function (): void {
    foreach (range(1, PruneAddressHits::CHUNK + 5) as $number) {
        NotFoundPath::factory()->at("/wp-{$number}.php")->create();
    }
    NotFoundPath::factory()->at('/lid-worden-oud')->create();

    expect(PruneAddressHits::run()->botPaths)->toBe(PruneAddressHits::CHUNK + 5)
        ->and(NotFoundPath::query()->pluck('path')->all())->toBe(['/lid-worden-oud']);
});
