<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Http\Cms\ArticleSketch;
use Made\CmsPackage\Http\Cms\PhotoField;

/**
 * The photo field of an article holding the photo of $id.
 *
 * @return array<string, mixed>
 */
function sketchPhoto(?int $id): array
{
    return PhotoField::make(
        name: 'photo',
        id: 'made-cms-foto',
        texts: 'news.new.photo',
        place: 'Nieuw bericht',
        value: $id,
        file: PhotoField::file($id),
        refusal: null,
        folder: null,
        screens: [Screen::News],
    );
}

it('draws the title with its emphasis, the date line, the summary and the photo small', function (): void {
    $media = Media::factory()->create();
    $file = PhotoField::file($media->id);

    $sketch = ArticleSketch::make(sketchPhoto($media->id), $file, 'De *open* dag', 'Verschijnt bij publicatie', 'Kom kijken.', 'title');

    expect($sketch['title'])->toBe([
        ['text' => 'De ', 'emphasis' => false],
        ['text' => 'open', 'emphasis' => true],
        ['text' => ' dag', 'emphasis' => false],
    ])->and($sketch['date'])->toBe('Verschijnt bij publicatie')
        ->and($sketch['summary'])->toBe('Kom kijken.')
        ->and($sketch['preview'])->toBe($file?->thumb)
        ->and($sketch['preview'])->not->toBeNull();
});

it('has no photo to show without one', function (): void {
    expect(ArticleSketch::make(sketchPhoto(null), null, '', '', '', 'title')['preview'])->toBeNull();
});

it('follows the title only when it is a field of the same form, and always the summary', function (): void {
    $withTitle = ArticleSketch::make(sketchPhoto(null), null, 'Titel', '', '', 'title')['config'];
    $withoutTitle = ArticleSketch::make(sketchPhoto(null), null, 'Titel', '', '', null)['config'];

    expect($withTitle['follow'])->toMatchArray(['title' => 'title', 'description' => 'summary'])
        ->and($withoutTitle['follow'])->toMatchArray(['title' => null, 'description' => 'summary'])
        ->and($withTitle['submit'])->toBe('always')
        ->and($withTitle['focal'])->toBeTrue()
        ->and($withTitle['follow']['emphasis'])->toBe('\*([^\s*](?:[^*]*[^\s*])?)\*');
});
