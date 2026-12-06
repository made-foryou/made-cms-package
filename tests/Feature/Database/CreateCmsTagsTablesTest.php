<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

function tagsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_05_000100_create_cms_tags_table.php';
}

function pageTagsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_05_000200_create_cms_page_tags_table.php';
}

it('creates the tables of the tags and takes them away again', function (): void {
    expect(Schema::hasColumns('cms_tags', ['name', 'key', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('cms_page_tags', ['page_id', 'tag_id', 'created_at', 'updated_at']))->toBeTrue();

    pageTagsMigration()->down();
    tagsMigration()->down();

    expect(Schema::hasTable('cms_page_tags'))->toBeFalse()
        ->and(Schema::hasTable('cms_tags'))->toBeFalse();

    tagsMigration()->up();
    pageTagsMigration()->up();

    expect(Schema::hasColumns('cms_tags', ['name', 'key']))->toBeTrue()
        ->and(Schema::hasColumns('cms_page_tags', ['page_id', 'tag_id']))->toBeTrue();
});

it('holds a key once', function (): void {
    Tag::factory()->named('Actie')->create();

    expect(fn () => Tag::factory()->named('actie')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('gives a page a tag once', function (): void {
    $page = Page::factory()->create();
    $tag = Tag::factory()->create();
    PageTag::factory()->for($page)->for($tag)->create();

    expect(fn () => PageTag::factory()->for($page)->for($tag)->create())->toThrow(UniqueConstraintViolationException::class);
});

it('takes the tags of a page along when the page is pruned', function (): void {
    $page = Page::factory()->create();
    PageTag::factory()->for($page)->create();

    $page->forceDelete();

    expect(PageTag::query()->count())->toBe(0)
        ->and(Tag::query()->count())->toBe(1);
});

it('takes the pages of a tag along when the tag is deleted', function (): void {
    $tag = Tag::factory()->create();
    PageTag::factory()->for($tag)->create();

    $tag->delete();

    expect(PageTag::query()->count())->toBe(0)
        ->and(Page::query()->count())->toBe(1);
});
