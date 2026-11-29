<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\CountImagesWithoutAlt;
use Made\CmsPackage\Content\Actions\DescribeImageInRound;
use Made\CmsPackage\Content\Data\AltRoundStep;
use Made\CmsPackage\Content\Data\ImageDescription;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Exceptions\AltTextRefused;
use Made\CmsPackage\Content\Models\Media;

it('saves the alt text, puts the image in order and gives the next of the round', function (): void {
    [$first, $second] = Media::factory()->count(2)->create()->all();

    $step = DescribeImageInRound::run($second, new ImageDescription('Het eerste team'), AltFilter::Missing);

    expect($step)->toEqual(new AltRoundStep(AltFilter::Missing, AltStanding::Described, inRound: true, settled: true, next: $first->id))
        ->and($second->refresh()->alt)->toBe('Het eerste team')
        ->and(CountImagesWithoutAlt::run())->toBe(1);
});

it('makes an image decorative, which wins from a typed text', function (): void {
    $media = Media::factory()->create();

    $step = DescribeImageInRound::run($media, new ImageDescription('Krijtstrepen', decorative: true), AltFilter::Missing);

    expect($step->settled)->toBeTrue()
        ->and($media->refresh()->decorative)->toBeTrue()
        ->and($media->alt)->toBeNull();
});

it('takes the decorative choice away when it is unticked without a text, and gives it back when it is ticked', function (): void {
    [$first, $second] = Media::factory()->count(2)->decorative()->create()->all();

    $step = DescribeImageInRound::run($second, new ImageDescription(' '), AltFilter::Decorative);

    expect($step)->toEqual(new AltRoundStep(AltFilter::Decorative, AltStanding::Missing, inRound: true, settled: false, next: $first->id))
        ->and($second->refresh()->decorative)->toBeFalse()
        ->and(CountImagesWithoutAlt::run())->toBe(1)
        ->and(DescribeImageInRound::run($first, new ImageDescription(null, decorative: true))->standing)->toBe(AltStanding::Decorative);
});

it('keeps an image that only got its file name in the round of work', function (): void {
    $media = Media::factory()->create(['name' => 'img-4821']);

    $step = DescribeImageInRound::run($media, new ImageDescription('IMG_4821.jpg'), AltFilter::Missing);

    expect($step)->toEqual(new AltRoundStep(AltFilter::Missing, AltStanding::FileName, inRound: true, settled: false, next: null));
});

it('settles nothing in a round to look over, and saves an image outside the round on its own', function (): void {
    $described = Media::factory()->withAlt('Het eerste team')->create();
    $missing = Media::factory()->create();

    expect(DescribeImageInRound::run($described, new ImageDescription('Het tweede team'), AltFilter::Described))
        ->toEqual(new AltRoundStep(AltFilter::Described, AltStanding::Described, inRound: true, settled: false, next: null))
        ->and(DescribeImageInRound::run($missing, new ImageDescription('Training'), AltFilter::Decorative))
        ->toEqual(new AltRoundStep(AltFilter::Decorative, AltStanding::Described, inRound: false, settled: false, next: null))
        ->and(DescribeImageInRound::run(Media::factory()->create(), new ImageDescription('Zaal'))->filter)->toBe(AltFilter::Missing);
});

it('refuses a file that is no image, and a text too long for an alt text', function (Closure $make, ?string $alt, string $error): void {
    try {
        DescribeImageInRound::run($make(), new ImageDescription($alt), AltFilter::Missing);
        $this->fail('The file was saved.');
    } catch (AltTextRefused $exception) {
        expect($exception->errors())->toBe(['alt' => [$error]]);
    }
})->with([
    'a document' => [fn (): Media => Media::factory()->document()->create(), 'Schema', 'Alleen een afbeelding krijgt hier een alt-tekst.'],
    'too long' => [fn (): Media => Media::factory()->create(), str_repeat('a', 256), 'Een alt-tekst mag hoogstens 255 tekens zijn.'],
]);
