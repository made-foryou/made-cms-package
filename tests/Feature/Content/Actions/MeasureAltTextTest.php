<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MeasureAltText;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Models\Media;

it('says how the alt text of an image stands', function (?string $alt, string $name, AltStanding $standing): void {
    $media = Media::factory()->make(['name' => $name, 'alt' => $alt]);

    expect(MeasureAltText::run($media))->toBe($standing);
})->with([
    'none' => [null, 'img-4821', AltStanding::Missing],
    'blank' => ['   ', 'img-4821', AltStanding::Missing],
    'the name of a camera' => ['IMG_4821', 'img-4821', AltStanding::FileName],
    'with its extension' => ['IMG_4821.JPG', 'img-4821', AltStanding::FileName],
    'the slug itself' => ['teamfoto-merwestad-1', 'teamfoto-merwestad-1', AltStanding::FileName],
    'underscores and capitals' => ['Teamfoto_Merwestad_1.webp', 'teamfoto-merwestad-1', AltStanding::FileName],
    'words, however short' => ['teamfoto merwestad 1', 'teamfoto-merwestad-1', AltStanding::Described],
    'the proposal from the name' => ['Teamfoto merwestad 1.', 'teamfoto-merwestad-1', AltStanding::Described],
    'the name of another file' => ['IMG_4822', 'img-4821', AltStanding::Described],
    'a description' => ['Het eerste team voor de tafels', 'teamfoto-merwestad-1', AltStanding::Described],
]);

it('says an image left without an alt text on purpose is decorative', function (): void {
    expect(MeasureAltText::run(Media::factory()->decorative()->make()))->toBe(AltStanding::Decorative)
        ->and(AltStanding::Decorative->needsWork())->toBeFalse()
        ->and(AltStanding::FileName->needsWork())->toBeTrue();
});
