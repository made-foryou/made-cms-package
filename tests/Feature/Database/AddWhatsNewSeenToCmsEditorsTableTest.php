<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function whatsNewSeenMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_03_000100_add_whats_new_seen_to_cms_editors_table.php';
}

it('adds the version an editor saw and takes it away again', function (): void {
    whatsNewSeenMigration()->down();

    expect(Schema::hasColumn('cms_editors', 'whats_new_seen'))->toBeFalse();

    whatsNewSeenMigration()->up();

    $columns = collect(Schema::getColumns('cms_editors'))->keyBy('name');

    expect($columns['whats_new_seen']['nullable'] ?? null)->toBeTrue();
});

it('leaves an account that was there already without a version', function (): void {
    whatsNewSeenMigration()->down();
    $id = DB::table('cms_editors')->insertGetId(['name' => 'Redacteur', 'email' => 'redacteur@example.com', 'roles' => '["content-manager"]']);

    whatsNewSeenMigration()->up();

    expect(DB::table('cms_editors')->find($id)?->whats_new_seen)->toBeNull();
});

it('leaves a database that has the column already as it is', function (): void {
    whatsNewSeenMigration()->up();

    expect(Schema::hasColumn('cms_editors', 'whats_new_seen'))->toBeTrue();
});
