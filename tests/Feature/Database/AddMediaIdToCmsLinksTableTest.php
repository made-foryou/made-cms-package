<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Data\LinkTarget;

function linkMediaMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_15_000000_add_media_id_to_cms_links_table.php';
}

it('adds the file of a destination and takes it away again', function (): void {
    linkMediaMigration()->down();

    expect(Schema::hasColumn('cms_links', 'media_id'))->toBeFalse();

    linkMediaMigration()->up();

    expect(collect(Schema::getColumns('cms_links'))->keyBy('name')['media_id']['nullable'] ?? null)->toBeTrue();
});

it('takes a destination that was there already as one without a file', function (): void {
    linkMediaMigration()->down();
    $id = DB::table('cms_links')->insertGetId([
        'kind' => 'address',
        'target_key' => LinkTarget::from(['url' => '/teams'])?->key(),
        'url' => '/teams',
    ]);

    linkMediaMigration()->up();

    expect(DB::table('cms_links')->find($id)?->media_id)->toBeNull();
});

it('leaves a database that has the column already as it is', function (): void {
    linkMediaMigration()->up();

    expect(Schema::hasColumn('cms_links', 'media_id'))->toBeTrue();
});
