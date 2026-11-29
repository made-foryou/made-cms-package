<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Content\Models\Media;

function decorativeMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_11_29_000000_add_decorative_to_cms_media_table.php';
}

/**
 * Inserts a row of the library as it was before the migration, without its columns.
 *
 * @param  array<string, mixed>  $attributes
 */
function mediaBeforeDecorative(array $attributes = []): int
{
    $media = Media::factory()->make($attributes);

    return Schema::getConnection()->table('cms_media')->insertGetId(
        collect($media->getAttributes())->except(['decorative', 'described_at'])->all(),
    );
}

it('adds whether an image is decorative and when it was described, and takes them away again', function (): void {
    decorativeMigration()->down();

    expect(Schema::hasColumn('cms_media', 'decorative'))->toBeFalse()
        ->and(Schema::hasColumn('cms_media', 'described_at'))->toBeFalse();

    decorativeMigration()->up();

    $columns = collect(Schema::getColumns('cms_media'));

    expect($columns->firstWhere('name', 'decorative')['nullable'] ?? null)->toBeFalse()
        ->and($columns->firstWhere('name', 'described_at')['nullable'] ?? null)->toBeTrue();
});

it('makes no file that was there decorative', function (): void {
    decorativeMigration()->down();
    $id = mediaBeforeDecorative();

    decorativeMigration()->up();

    expect(Media::query()->findOrFail($id)->decorative)->toBeFalse();
});

it('takes the last change of a file with an alt text as the moment it was described', function (): void {
    decorativeMigration()->down();
    $described = mediaBeforeDecorative(['alt' => 'Het team in clubtenue', 'updated_at' => '2026-11-20 10:30:00']);
    $missing = mediaBeforeDecorative(['alt' => null, 'updated_at' => '2026-11-21 10:30:00']);

    decorativeMigration()->up();

    expect(Media::query()->findOrFail($described)->described_at?->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00')
        ->and(Media::query()->findOrFail($missing)->described_at)->toBeNull();
});

it('leaves a database that has the columns already as it is', function (): void {
    decorativeMigration()->up();

    expect(Schema::hasColumn('cms_media', 'decorative'))->toBeTrue()
        ->and(Schema::hasColumn('cms_media', 'described_at'))->toBeTrue();
});
