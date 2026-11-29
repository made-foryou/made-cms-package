<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Page;

function linkUsagesMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_11_30_000100_create_cms_link_usages_table.php';
}

/**
 * @return array<string, mixed>
 */
function linkUsageRow(int $linkId, int $pageId): array
{
    return ['link_id' => $linkId, 'page_id' => $pageId, 'version' => 'published', 'strip_id' => 'hero-1', 'strip_type' => 'hero', 'field' => 'knop.link', 'text' => 'Lid worden', 'text_source' => 'button', 'deviates' => false];
}

it('creates the table of the places of links and takes it away again', function (): void {
    $columns = ['link_id', 'page_id', 'version', 'strip_id', 'strip_type', 'field', 'text', 'text_source', 'deviates'];

    expect(Schema::hasColumns('cms_link_usages', $columns))->toBeTrue();

    linkUsagesMigration()->down();

    expect(Schema::hasTable('cms_link_usages'))->toBeFalse();

    linkUsagesMigration()->up();

    expect(Schema::hasColumns('cms_link_usages', $columns))->toBeTrue();
});

it('holds a place once, never deletes a destination in use, and goes with its page', function (): void {
    $page = Page::factory()->create();
    $link = DB::table('cms_links')->insertGetId(['kind' => 'address', 'target_key' => str_repeat('c', 64), 'url' => 'https://example.org']);
    DB::table('cms_link_usages')->insert(linkUsageRow($link, $page->id));

    expect(fn () => DB::transaction(fn () => DB::table('cms_link_usages')->insert(linkUsageRow($link, $page->id))))->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('cms_links')->delete($link)))->toThrow(QueryException::class);

    $page->forceDelete();

    expect(DB::table('cms_link_usages')->count())->toBe(0);
});
