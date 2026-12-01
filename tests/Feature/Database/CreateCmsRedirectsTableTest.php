<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Link;

function redirectsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_11_30_000200_create_cms_redirects_table.php';
}

it('creates the table of the redirects and takes it away again', function (): void {
    $columns = ['link_id', 'type', 'origin', 'ends_on', 'last_used_at', 'created_by', 'created_at', 'updated_at'];

    expect(Schema::hasColumns('cms_redirects', $columns))->toBeTrue();

    redirectsMigration()->down();

    expect(Schema::hasTable('cms_redirects'))->toBeFalse();

    redirectsMigration()->up();
    (require __DIR__.'/../../../database/migrations/2026_12_01_000000_add_from_page_id_to_cms_redirects_table.php')->up();

    expect(Schema::hasColumns('cms_redirects', [...$columns, 'from_page_id']))->toBeTrue();
});

it('never deletes a destination a redirect goes to', function (): void {
    $link = Link::factory()->create();
    DB::table('cms_redirects')->insert(['link_id' => $link->id, 'type' => 'permanent', 'origin' => 'manual']);

    expect(fn () => DB::transaction(fn () => DB::table('cms_links')->where('id', $link->id)->delete()))->toThrow(QueryException::class)
        ->and(DB::table('cms_links')->count())->toBe(1);
});
