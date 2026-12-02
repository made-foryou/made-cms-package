<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function siteVersionsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_03_000000_create_cms_site_versions_table.php';
}

it('creates the table of the versions this site ran and takes it away again', function (): void {
    expect(Schema::hasColumns('cms_site_versions', ['id', 'version', 'first_ran_at']))->toBeTrue();

    siteVersionsMigration()->down();

    expect(Schema::hasTable('cms_site_versions'))->toBeFalse();

    siteVersionsMigration()->up();

    expect(Schema::hasColumns('cms_site_versions', ['id', 'version', 'first_ran_at']))->toBeTrue();
});

it('holds a version once', function (): void {
    DB::table('cms_site_versions')->insert(['version' => '0.3.0', 'first_ran_at' => now()]);

    expect(fn () => DB::transaction(fn () => DB::table('cms_site_versions')->insert(['version' => '0.3.0', 'first_ran_at' => now()])))
        ->toThrow(UniqueConstraintViolationException::class);
});
