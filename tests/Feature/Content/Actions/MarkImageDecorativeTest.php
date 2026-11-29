<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Content\Actions\MarkImageDecorative;
use Made\CmsPackage\Content\Events\AltTextUpdated;
use Made\CmsPackage\Content\Models\Media;

it('leaves an image without an alt text on purpose, and notes when', function (): void {
    $this->freezeSecond();
    Event::fake([AltTextUpdated::class]);
    $media = Media::factory()->withAlt('Krijtstrepen')->create(['described_at' => null]);

    MarkImageDecorative::run($media);

    $stored = Media::query()->findOrFail($media->id);
    expect($stored->decorative)->toBeTrue()
        ->and($stored->alt)->toBeNull()
        ->and($stored->described_at?->equalTo(now()))->toBeTrue()
        ->and(Media::query()->withoutAlt()->count())->toBe(0);
    Event::assertDispatched(AltTextUpdated::class, fn (AltTextUpdated $event): bool => $event->media->is($media));
});

it('changes nothing for an image that is decorative already', function (): void {
    Event::fake([AltTextUpdated::class]);
    $media = Media::factory()->decorative()->create(['described_at' => '2026-11-20 10:30:00']);

    MarkImageDecorative::run($media);

    expect(Media::query()->findOrFail($media->id)->described_at?->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00');
    Event::assertNotDispatched(AltTextUpdated::class);
});

it('refuses a file that is no image', function (Closure $make): void {
    $media = $make();

    try {
        MarkImageDecorative::run($media);
        $this->fail('The file was made decorative.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['decorative' => ['Alleen een afbeelding kan decoratief zijn.']]);
    }

    expect(Media::query()->findOrFail($media->id)->decorative)->toBeFalse();
})->with([
    'a document' => [fn (): Media => Media::factory()->document()->create()],
    'a video' => [fn (): Media => Media::factory()->video()->create()],
]);
