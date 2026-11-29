<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Content\Actions\UnmarkImageDecorative;
use Made\CmsPackage\Content\Events\AltTextUpdated;
use Made\CmsPackage\Content\Models\Media;

it('takes the decorative choice away, so the image is one without an alt text again', function (): void {
    Event::fake([AltTextUpdated::class]);
    $media = Media::factory()->decorative()->create(['described_at' => '2026-11-20 10:30:00']);

    UnmarkImageDecorative::run($media);

    $stored = Media::query()->findOrFail($media->id);
    expect($stored->decorative)->toBeFalse()
        ->and($stored->alt)->toBeNull()
        ->and($stored->described_at)->toBeNull()
        ->and(Media::query()->withoutAlt()->pluck('id')->all())->toBe([$media->id]);
    Event::assertDispatched(AltTextUpdated::class, fn (AltTextUpdated $event): bool => $event->media->is($media));
});

it('changes nothing for an image that is not decorative', function (): void {
    Event::fake([AltTextUpdated::class]);
    $media = Media::factory()->withAlt('Het eerste team')->create(['described_at' => '2026-11-20 10:30:00']);

    UnmarkImageDecorative::run($media);

    $stored = Media::query()->findOrFail($media->id);
    expect($stored->alt)->toBe('Het eerste team')
        ->and($stored->described_at?->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00');
    Event::assertNotDispatched(AltTextUpdated::class);
});
