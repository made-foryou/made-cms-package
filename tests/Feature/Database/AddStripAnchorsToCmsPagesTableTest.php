<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function stripAnchorsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_15_000200_add_strip_anchors_to_cms_pages_table.php';
}

it('adds the anchors of the strips of a page and takes them away again', function (): void {
    stripAnchorsMigration()->down();

    expect(Schema::hasColumn('cms_pages', 'strip_anchors'))->toBeFalse();

    stripAnchorsMigration()->up();

    expect(collect(Schema::getColumns('cms_pages'))->keyBy('name')['strip_anchors']['nullable'] ?? null)->toBeTrue();
});

it('takes a page that was there already as one whose anchors are not fixed yet', function (): void {
    stripAnchorsMigration()->down();
    $id = DB::table('cms_pages')->insertGetId([
        'title' => 'Privacy',
        'slug' => 'privacy',
        'strips' => '[]',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    stripAnchorsMigration()->up();

    expect(DB::table('cms_pages')->find($id)?->strip_anchors)->toBeNull();
});

it('leaves a database that has the column already as it is', function (): void {
    stripAnchorsMigration()->up();

    expect(Schema::hasColumn('cms_pages', 'strip_anchors'))->toBeTrue();
});
