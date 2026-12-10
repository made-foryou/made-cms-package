<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Page;

function featuredMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_10_000000_add_featured_to_cms_pages_table.php';
}

it('adds whether an article is featured and takes it away again', function (): void {
    featuredMigration()->down();

    expect(Schema::hasColumn('cms_pages', 'featured'))->toBeFalse();

    featuredMigration()->up();

    $columns = collect(Schema::getColumns('cms_pages'))->keyBy('name');

    expect($columns['featured']['nullable'] ?? null)->toBeFalse();
});

it('leaves every page that was there already not featured', function (): void {
    featuredMigration()->down();

    $id = DB::table('cms_pages')->insertGetId([
        'title' => 'Open dag',
        'slug' => 'open-dag',
        'strips' => '[]',
        'collection' => 'nieuws',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    featuredMigration()->up();

    expect(Page::query()->findOrFail($id)->featured)->toBeFalse();
});

it('leaves a database that has the column already as it is', function (): void {
    featuredMigration()->up();

    expect(Schema::hasColumn('cms_pages', 'featured'))->toBeTrue();
});
