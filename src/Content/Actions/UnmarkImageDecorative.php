<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Events\AltTextUpdated;
use Made\CmsPackage\Content\Models\Media;

final class UnmarkImageDecorative
{
    use AsAction;

    /**
     * Takes back the choice that an image is decorative, without giving it a text: it is an image without an alt text
     * again, counted as one everywhere. An editor unticks the choice on the screen Alt-teksten; a blank text through
     * UpdateAltText leaves a decorative image as it is, because Media has no choice to untick.
     */
    public function handle(Media $media): Media
    {
        if (! $media->decorative) {
            return $media;
        }

        $media->alt = null;
        $media->decorative = false;
        $media->described_at = null;
        $media->save();

        AltTextUpdated::dispatch($media);

        return $media;
    }
}
