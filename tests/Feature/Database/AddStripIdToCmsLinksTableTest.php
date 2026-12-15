<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Data\LinkTarget;

function linkStripMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_15_000100_add_strip_id_to_cms_links_table.php';
}

it('adds the strip of a destination and takes it away again', function (): void {
    linkStripMigration()->down();

    expect(Schema::hasColumn('cms_links', 'strip_id'))->toBeFalse();

    linkStripMigration()->up();

    expect(collect(Schema::getColumns('cms_links'))->keyBy('name')['strip_id']['nullable'] ?? null)->toBeTrue();
});

it('takes a destination that was there already as one without a strip', function (): void {
    linkStripMigration()->down();
    $id = DB::table('cms_links')->insertGetId([
        'kind' => 'address',
        'target_key' => LinkTarget::from(['url' => '/teams'])?->key(),
        'url' => '/teams',
    ]);

    linkStripMigration()->up();

    expect(DB::table('cms_links')->find($id)?->strip_id)->toBeNull();
});

it('leaves a database that has the column already as it is', function (): void {
    linkStripMigration()->up();

    expect(Schema::hasColumn('cms_links', 'strip_id'))->toBeTrue();
});
