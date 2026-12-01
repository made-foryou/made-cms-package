<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

function fromPageMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_01_000000_add_from_page_id_to_cms_redirects_table.php';
}

it('adds the page whose address a redirect was and takes it away again', function (): void {
    fromPageMigration()->down();

    expect(Schema::hasColumn('cms_redirects', 'from_page_id'))->toBeFalse()
        ->and(collect(Schema::getForeignKeys('cms_redirects'))->firstWhere('columns', ['from_page_id']))->toBeNull();

    fromPageMigration()->up();

    $column = collect(Schema::getColumns('cms_redirects'))->firstWhere('name', 'from_page_id');
    $key = collect(Schema::getForeignKeys('cms_redirects'))->firstWhere('columns', ['from_page_id']);

    expect($column['nullable'] ?? null)->toBeTrue()
        ->and($key['foreign_table'] ?? null)->toBe('cms_pages')
        ->and($key['on_delete'] ?? null)->toBe('set null');
});

it('does not know the page of a redirect that was there already', function (): void {
    fromPageMigration()->down();
    $link = Link::factory()->create();
    $id = DB::table('cms_redirects')->insertGetId(['link_id' => $link->id, 'type' => 'permanent', 'origin' => 'moved']);

    fromPageMigration()->up();

    expect(DB::table('cms_redirects')->find($id)?->from_page_id)->toBeNull();
});

it('keeps the redirect when its page is removed for good', function (): void {
    $page = Page::factory()->create(['deleted_at' => now()]);
    $redirect = Redirect::factory()->create(['from_page_id' => $page->id]);

    $page->forceDelete();

    expect($redirect->refresh()->from_page_id)->toBeNull();
});

it('refuses a page that is not there', function (): void {
    Redirect::factory()->create(['from_page_id' => missingId()]);
})->throws(QueryException::class);

it('leaves a database that has the column already as it is', function (): void {
    fromPageMigration()->up();

    expect(Schema::hasColumn('cms_redirects', 'from_page_id'))->toBeTrue();
});
