<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Content\Models\Media;

beforeEach(function (): void {
    Storage::fake('public');
});

it('says how many svgs it checked when the check takes them all', function (): void {
    Storage::disk('public')->put('media/01k1/logo.svg', (string) file_get_contents(mediaFixture('logo.svg')));
    Media::factory()->create(['path' => 'media/01k1/logo.svg', 'mime' => 'image/svg+xml', 'original_path' => null, 'thumb_path' => null]);

    $this->artisan('made-cms:media-svgs')
        ->expectsOutputToContain('1 svg gecontroleerd; de controle neemt ze allemaal aan.')
        ->assertSuccessful();
});

it('names every svg the check refuses now, and fails', function (): void {
    Storage::disk('public')->put('media/01k1/verborgen.svg', (string) file_get_contents(utf7Svg()));
    $encoded = Media::factory()->create(['name' => 'verborgen', 'path' => 'media/01k1/verborgen.svg', 'mime' => 'image/svg+xml', 'original_path' => null, 'thumb_path' => null]);
    Storage::disk('public')->put('media/01k2/script.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $unsafe = Media::factory()->create(['name' => 'script', 'path' => 'media/01k2/script.svg', 'mime' => 'image/svg+xml', 'original_path' => null, 'thumb_path' => null]);
    $gone = Media::factory()->create(['name' => 'weg', 'path' => 'media/01k3/weg.svg', 'mime' => 'image/svg+xml', 'original_path' => null, 'thumb_path' => null]);

    $this->artisan('made-cms:media-svgs')
        ->expectsOutputToContain('3 svg’s gecontroleerd; de controle weigert er 3. Vervang of verwijder ze in Media.')
        ->expectsOutputToContain("verborgen (#{$encoded->id}): staat niet in UTF-8.")
        ->expectsOutputToContain("script (#{$unsafe->id}): bevat code die de site niet toelaat.")
        ->expectsOutputToContain("weg (#{$gone->id}): het bestand staat niet op de media-disk.")
        ->assertFailed();
});

it('says when the library has no svgs', function (): void {
    $this->artisan('made-cms:media-svgs')
        ->expectsOutputToContain('Geen svg’s gecontroleerd; de controle neemt ze allemaal aan.')
        ->assertSuccessful();
});
