<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

function articleFieldsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_08_000000_add_article_fields_to_cms_pages_table.php';
}

/**
 * @param  array<string, mixed>  $values
 */
function insertStoredPage(array $values): int
{
    return DB::table('cms_pages')->insertGetId([
        'title' => 'Open dag',
        'slug' => 'open-dag',
        'strips' => '[]',
        'created_at' => now(),
        'updated_at' => now(),
        ...$values,
    ]);
}

it('adds the fields of an article and takes them away again', function (): void {
    articleFieldsMigration()->down();

    foreach (['author_id', 'author_shown', 'dated_at', 'summary', 'photo_id'] as $column) {
        expect(Schema::hasColumn('cms_pages', $column))->toBeFalse();
    }

    expect(collect(Schema::getForeignKeys('cms_pages'))->firstWhere('columns', ['author_id']))->toBeNull()
        ->and(collect(Schema::getForeignKeys('cms_pages'))->firstWhere('columns', ['photo_id']))->toBeNull();

    articleFieldsMigration()->up();

    $columns = collect(Schema::getColumns('cms_pages'))->keyBy('name');
    $author = collect(Schema::getForeignKeys('cms_pages'))->firstWhere('columns', ['author_id']);
    $photo = collect(Schema::getForeignKeys('cms_pages'))->firstWhere('columns', ['photo_id']);

    expect($columns['author_id']['nullable'] ?? null)->toBeTrue()
        ->and($columns['author_shown']['nullable'] ?? null)->toBeFalse()
        ->and($columns['dated_at']['nullable'] ?? null)->toBeTrue()
        ->and($columns['summary']['nullable'] ?? null)->toBeTrue()
        ->and($columns['photo_id']['nullable'] ?? null)->toBeTrue()
        ->and($author['foreign_table'] ?? null)->toBe('cms_editors')
        ->and($author['on_delete'] ?? null)->toBe('set null')
        ->and($photo['foreign_table'] ?? null)->toBe('cms_media')
        ->and($photo['on_delete'] ?? null)->toBe('restrict');
});

it('gives an article that was there already its creator as author and its publication as its date', function (): void {
    // Without the overview page as parent: SQLite rebuilds the table for a new foreign key, and inside the
    // transaction of a test its foreign keys stay on, so no row may point at a page.
    $editor = Editor::factory()->create();
    articleFieldsMigration()->down();

    $published = insertStoredPage([
        'collection' => 'nieuws',
        'status' => 'published',
        'published_at' => '2026-10-22 10:12:00',
        'created_by' => $editor->id,
    ]);
    $draft = insertStoredPage(['slug' => 'zomertoernooi', 'collection' => 'nieuws', 'created_by' => $editor->id]);
    $page = insertStoredPage(['slug' => 'over-ons', 'status' => 'published', 'published_at' => '2026-10-22 10:12:00', 'created_by' => $editor->id]);

    articleFieldsMigration()->up();
    $article = Page::query()->findOrFail($published);

    expect($article->author_id)->toBe($editor->id)
        ->and($article->author_shown)->toBeTrue()
        ->and($article->dated_at?->toDateTimeString())->toBe('2026-10-22 10:12:00')
        ->and($article->summary)->toBeNull()
        ->and($article->photo_id)->toBeNull()
        ->and(Page::query()->findOrFail($draft)->author_id)->toBe($editor->id)
        ->and(Page::query()->findOrFail($draft)->dated_at)->toBeNull()
        ->and(Page::query()->findOrFail($page)->author_id)->toBeNull()
        ->and(Page::query()->findOrFail($page)->dated_at)->toBeNull();
});

it('leaves an article without an author when its editor is removed', function (): void {
    $editor = Editor::factory()->create();
    $article = Page::factory()->article(Page::factory()->create())->byAuthor($editor)->create();

    expect(Page::query()->findOrFail($article->id)->author_id)->toBe($editor->id);

    $editor->delete();

    expect(Page::query()->findOrFail($article->id)->author_id)->toBeNull();
});

it('refuses an author that is not there', function (): void {
    Page::factory()->article(Page::factory()->create())->create(['author_id' => missingId()]);
})->throws(QueryException::class);

it('keeps a file an article shows as its photo', function (): void {
    $media = Media::factory()->create();
    $article = Page::factory()->article(Page::factory()->create())->withPhoto($media)->create();

    expect(Page::query()->findOrFail($article->id)->photo_id)->toBe($media->id);

    $media->delete();
})->throws(QueryException::class);

it('leaves a database that has the columns already as it is', function (): void {
    articleFieldsMigration()->up();

    expect(Schema::hasColumn('cms_pages', 'author_id'))->toBeTrue()
        ->and(Schema::hasColumn('cms_pages', 'photo_id'))->toBeTrue();
});
