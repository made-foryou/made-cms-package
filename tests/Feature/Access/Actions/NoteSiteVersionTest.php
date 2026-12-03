<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\NoteSiteVersion;
use Made\CmsPackage\Access\Events\SiteVersionNoted;
use Made\CmsPackage\Access\Models\SiteVersion;

it('notes the moment this site first ran a version', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 08:12:00'));

    expect(NoteSiteVersion::run('0.3.0')->toDateTimeString())->toBe('2026-12-09 08:12:00')
        ->and(SiteVersion::query()->version('0.3.0')->count())->toBe(1);
});

it('keeps that moment when the site runs the version again', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 08:12:00'));
    NoteSiteVersion::run('0.3.0');
    $this->travelTo(CarbonImmutable::parse('2026-12-20 14:00:00'));

    expect(NoteSiteVersion::run('0.3.0')->toDateTimeString())->toBe('2026-12-09 08:12:00')
        ->and(SiteVersion::query()->count())->toBe(1);
});

it('notes every version by itself', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00:00'));
    NoteSiteVersion::run('0.2.0');
    $this->travelTo(CarbonImmutable::parse('2027-01-12 09:30:00'));

    expect(NoteSiteVersion::run('0.3.0')->toDateTimeString())->toBe('2027-01-12 09:30:00')
        ->and(SiteVersion::query()->orderBy('version')->pluck('version')->all())->toBe(['0.2.0', '0.3.0']);
});

it('writes nothing when the version is noted already', function (): void {
    SiteVersion::factory()->create(['version' => '0.3.0', 'first_ran_at' => CarbonImmutable::parse('2026-12-09 08:12:00')]);

    DB::enableQueryLog();
    NoteSiteVersion::run('0.3.0');

    expect(DB::getQueryLog())->toHaveCount(1);
});

it('says once that this site runs a version it never ran', function (): void {
    Event::fake([SiteVersionNoted::class]);

    NoteSiteVersion::run('0.3.0');
    NoteSiteVersion::run('0.3.0');

    Event::assertDispatchedTimes(SiteVersionNoted::class, 1);
    Event::assertDispatched(SiteVersionNoted::class, fn (SiteVersionNoted $event): bool => $event->version === '0.3.0');
});

it('says it again for the next version', function (): void {
    Event::fake([SiteVersionNoted::class]);

    NoteSiteVersion::run('0.2.0');
    NoteSiteVersion::run('0.3.0');

    Event::assertDispatched(SiteVersionNoted::class, fn (SiteVersionNoted $event): bool => $event->version === '0.2.0');
    Event::assertDispatched(SiteVersionNoted::class, fn (SiteVersionNoted $event): bool => $event->version === '0.3.0');
});

it('leaves it to the server that noted the version first, also between its read and its insert', function (): void {
    Event::fake([SiteVersionNoted::class]);
    $otherServer = true;

    DB::listen(function (QueryExecuted $query) use (&$otherServer): void {
        if ($otherServer && str_starts_with(strtolower($query->sql), 'select') && str_contains($query->sql, 'cms_site_versions')) {
            $otherServer = false;
            DB::table('cms_site_versions')->insert(['version' => '0.3.0', 'first_ran_at' => now()]);
        }
    });

    NoteSiteVersion::run('0.3.0');

    expect(SiteVersion::query()->count())->toBe(1);
    Event::assertNotDispatched(SiteVersionNoted::class);
});
