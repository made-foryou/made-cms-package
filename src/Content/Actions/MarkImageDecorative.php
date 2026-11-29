<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Events\AltTextUpdated;
use Made\CmsPackage\Content\Models\Media;

final class MarkImageDecorative
{
    use AsAction;

    /**
     * Leaves an image without an alt text on purpose (a mood picture, a pattern): it renders with an empty alt, so a
     * screen reader passes it by, and it no longer counts as an image without one. An alt text it had goes, so the
     * site never holds a text it does not show; giving it a text again (UpdateAltText) lifts it.
     *
     * @throws ValidationException keyed by "decorative" for a file that is no image
     */
    public function handle(Media $media): Media
    {
        if ($media->kind !== MediaKind::Image) {
            throw ValidationException::withMessages([
                'decorative' => (string) __('made-cms-package::media.errors.decorative'),
            ]);
        }

        if ($media->decorative && $media->alt === null) {
            return $media;
        }

        $media->alt = null;
        $media->decorative = true;
        $media->described_at = now()->toImmutable();
        $media->save();

        AltTextUpdated::dispatch($media);

        return $media;
    }
}
