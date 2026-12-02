<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Actions\NoteSiteVersion;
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
