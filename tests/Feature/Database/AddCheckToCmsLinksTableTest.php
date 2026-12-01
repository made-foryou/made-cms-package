<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Data\LinkTarget;

function linkCheckMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_02_000000_add_check_to_cms_links_table.php';
}

it('adds what the check of a destination found and takes it away again', function (): void {
    linkCheckMigration()->down();

    expect(Schema::hasColumns('cms_links', ['check_status', 'checked_at']))->toBeFalse();

    linkCheckMigration()->up();

    $columns = collect(Schema::getColumns('cms_links'))->keyBy('name');

    foreach (['check_status', 'check_reason', 'http_status', 'response_ms', 'checked_at'] as $name) {
        expect($columns[$name]['nullable'] ?? null)->toBeTrue();
    }

    expect($columns['check_failures']['nullable'] ?? null)->toBeFalse();
});

it('takes a destination that was there already as never checked', function (): void {
    linkCheckMigration()->down();
    $url = 'https://nttb.example/uitslagen';
    $id = DB::table('cms_links')->insertGetId([
        'kind' => 'address',
        'target_key' => LinkTarget::from(['url' => $url])?->key(),
        'url' => $url,
    ]);

    linkCheckMigration()->up();

    $row = DB::table('cms_links')->find($id);

    expect($row?->check_status)->toBeNull()
        ->and($row?->checked_at)->toBeNull()
        ->and((int) $row?->check_failures)->toBe(0);
});

it('leaves a database that has the columns already as it is', function (): void {
    linkCheckMigration()->up();

    expect(Schema::hasColumn('cms_links', 'check_status'))->toBeTrue();
});
