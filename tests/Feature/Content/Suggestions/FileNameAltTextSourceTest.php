<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\AltTextSuggestion;
use Made\CmsPackage\Content\Enums\SuggestionOrigin;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Suggestions\FileNameAltTextSource;

it('makes a sentence of the words of the file name', function (string $name, ?string $text): void {
    $suggestion = (new FileNameAltTextSource)->suggest(Media::factory()->make(['name' => $name]));

    expect($suggestion)->toEqual($text === null ? null : new AltTextSuggestion($text, SuggestionOrigin::FileName));
})->with([
    'a team' => ['teamfoto-merwestad-1', 'Teamfoto merwestad 1.'],
    'a year and a number in a series' => ['clubkampioenschappen-2026-3', 'Clubkampioenschappen 2026.'],
    'two words' => ['hero-zaal', 'Hero zaal.'],
    'a code of letters and digits' => ['a1b2c3d4e5-patroon-krijt', 'Patroon krijt.'],
    'a camera' => ['img-4821', null],
    'another camera' => ['dsc-00123', null],
    'a phone' => ['img-20260512-wa0003', null],
    'a chat app' => ['whatsapp-image-2026-05-12-at-14-30-00', null],
    'a screenshot' => ['screenshot-2026-11-29-at-10-30', null],
    'a phone of another brand' => ['pxl-20261112-093015123', null],
    'the name of an upload without one' => ['image', null],
]);
