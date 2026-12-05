<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

function menuItemsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_05_000000_create_cms_menu_items_table.php';
}

it('creates the table of the pages in the other menus and takes it away again', function (): void {
    $columns = ['menu', 'page_id', 'position', 'created_at', 'updated_at'];

    expect(Schema::hasColumns('cms_menu_items', $columns))->toBeTrue();

    menuItemsMigration()->down();

    expect(Schema::hasTable('cms_menu_items'))->toBeFalse();

    menuItemsMigration()->up();

    expect(Schema::hasColumns('cms_menu_items', $columns))->toBeTrue();
});

it('holds a page once per menu', function (): void {
    $page = Page::factory()->create();
    MenuItem::factory()->for($page)->create(['menu' => 'footer']);
    MenuItem::factory()->for($page)->create(['menu' => 'top-bar']);

    expect(fn () => MenuItem::factory()->for($page)->create(['menu' => 'footer']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('takes the rows of a page along when the page is pruned', function (): void {
    $page = Page::factory()->create();
    MenuItem::factory()->for($page)->create(['menu' => 'footer']);

    $page->forceDelete();

    expect(MenuItem::query()->count())->toBe(0);
});
