<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

function categoriesMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_10_000100_create_cms_categories_table.php';
}

function articleCategoryMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_10_000200_add_category_to_cms_pages_table.php';
}

it('creates the categories and the category of an article, and takes them away again', function (): void {
    expect(Schema::hasColumns('cms_categories', ['collection', 'name', 'name_key', 'slug', 'position', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumn('cms_pages', 'category_id'))->toBeTrue();

    articleCategoryMigration()->down();
    categoriesMigration()->down();

    expect(Schema::hasColumn('cms_pages', 'category_id'))->toBeFalse()
        ->and(Schema::hasTable('cms_categories'))->toBeFalse();

    categoriesMigration()->up();
    articleCategoryMigration()->up();

    expect(Schema::hasColumns('cms_categories', ['name', 'name_key', 'slug']))->toBeTrue()
        ->and(Schema::hasColumn('cms_pages', 'category_id'))->toBeTrue();
});

it('leaves a column that is there already alone', function (): void {
    articleCategoryMigration()->up();

    expect(Schema::hasColumn('cms_pages', 'category_id'))->toBeTrue();
});

it('holds a name once in a collection, in any capitals', function (): void {
    Category::factory()->named('Jeugd')->create();

    expect(fn () => Category::factory()->named('jeugd')->withSlug('jeugd-2')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('holds a slug once in a collection', function (): void {
    Category::factory()->named('Jeugd')->create();

    expect(fn () => Category::factory()->named('Junioren')->withSlug('jeugd')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('lets another collection have the same name and slug', function (): void {
    Category::factory()->named('Jeugd')->create();
    Category::factory()->named('Jeugd')->inCollection('agenda')->create();

    expect(Category::query()->count())->toBe(2);
});

it('leaves an article without a category when its category is deleted', function (): void {
    $category = Category::factory()->create();
    $overview = Page::factory()->create();
    $article = Page::factory()->article($overview)->inCategory($category)->create();

    $category->delete();

    expect($article->fresh()?->category_id)->toBeNull();
});
