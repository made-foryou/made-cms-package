<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Page;

function collectionMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_07_000000_add_collection_to_cms_pages_table.php';
}

it('adds the collection of a page and takes it away again', function (): void {
    collectionMigration()->down();

    expect(Schema::hasColumn('cms_pages', 'collection'))->toBeFalse();

    collectionMigration()->up();

    $column = collect(Schema::getColumns('cms_pages'))->firstWhere('name', 'collection');
    $indexed = collect(Schema::getIndexes('cms_pages'))->contains(fn (array $index): bool => $index['columns'] === ['collection']);

    expect($column['nullable'] ?? null)->toBeTrue()
        ->and($indexed)->toBeTrue();
});

it('keeps a page that was there already a page of the tree', function (): void {
    collectionMigration()->down();
    $id = DB::table('cms_pages')->insertGetId([
        'title' => 'Over ons',
        'slug' => 'over-ons',
        'strips' => '[]',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    collectionMigration()->up();

    expect(DB::table('cms_pages')->find($id)?->collection)->toBeNull();
});

it('keeps the collection of an article', function (): void {
    $overview = Page::factory()->at('/nieuws')->create();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

    expect(Page::query()->findOrFail($article->id))
        ->collection->toBe('nieuws')
        ->parent_id->toBe($overview->id)
        ->in_menu->toBeFalse();
});

it('leaves a database that has the column already as it is', function (): void {
    collectionMigration()->up();

    expect(Schema::hasColumn('cms_pages', 'collection'))->toBeTrue();
});
