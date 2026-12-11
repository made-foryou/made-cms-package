<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Content\Actions\CheckStoredSvgs;
use Made\CmsPackage\Content\Data\CheckedSvgs;
use Made\CmsPackage\Content\Models\Media;

beforeEach(function (): void {
    Storage::fake('public');
});

/**
 * An svg of the library with its file on the disk, or without one when the contents are null.
 */
function storedSvg(string $name, ?string $contents): Media
{
    $path = "media/{$name}/{$name}.svg";

    if ($contents !== null) {
        Storage::disk('public')->put($path, $contents);
    }

    return Media::factory()->create(['name' => $name, 'path' => $path, 'mime' => 'image/svg+xml', 'original_path' => null, 'thumb_path' => null]);
}

it('names every svg of the library the check refuses now, with the reason', function (): void {
    storedSvg('logo', (string) file_get_contents(mediaFixture('logo.svg')));
    $encoded = storedSvg('verborgen', (string) file_get_contents(utf7Svg()));
    $unsafe = storedSvg('script', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $broken = storedSvg('kapot', '<svg xmlns="http://www.w3.org/2000/svg"><g></svg>');
    $gone = storedSvg('weg', null);

    expect(CheckStoredSvgs::run())->toEqual(new CheckedSvgs(checked: 5, refused: [
        ['id' => $encoded->id, 'name' => 'verborgen', 'reason' => 'svg_encoding'],
        ['id' => $unsafe->id, 'name' => 'script', 'reason' => 'svg_unsafe'],
        ['id' => $broken->id, 'name' => 'kapot', 'reason' => 'unreadable'],
        ['id' => $gone->id, 'name' => 'weg', 'reason' => 'missing'],
    ]));
});

it('checks only the svgs and changes no file', function (): void {
    $contents = (string) file_get_contents(utf7Svg());
    $svg = storedSvg('verborgen', $contents);
    Storage::disk('public')->put('media/foto/foto.webp', 'geen svg');
    Media::factory()->create(['path' => 'media/foto/foto.webp']);
    Media::factory()->document()->create();

    $checked = CheckStoredSvgs::run();

    expect($checked->checked)->toBe(1)
        ->and(Storage::disk('public')->get($svg->path))->toBe($contents)
        ->and($svg->fresh()?->updated_at?->equalTo($svg->updated_at))->toBeTrue();
});

it('has nothing to say about a library without svgs', function (): void {
    expect(CheckStoredSvgs::run())->toEqual(new CheckedSvgs(checked: 0, refused: []));
});
