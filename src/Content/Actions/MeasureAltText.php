<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\MediaName;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Models\Media;

final class MeasureAltText
{
    use AsAction;

    /**
     * The extension of an image at the end of a file name ("IMG_4821.jpg").
     */
    private const string EXTENSION = '/\.(?:jpe?g|png|webp|gif|avif|svg|heic|heif|tiff?|bmp)$/i';

    /**
     * How the alt text of an image stands: decorative when it is left without one on purpose, missing without one,
     * only the file name when the text looks like the name of the file (no spaces, and without the extension of an
     * image the same slug as its name: "IMG_4821.jpg", "teamfoto-merwestad-1"), else described. A text with words
     * ("teamfoto merwestad 1") is a description, however short: the one rule of "alleen de bestandsnaam", counted on
     * the screen Alt-teksten only.
     */
    public function handle(Media $media): AltStanding
    {
        if ($media->decorative) {
            return AltStanding::Decorative;
        }

        $alt = trim((string) $media->alt);

        if ($alt === '') {
            return AltStanding::Missing;
        }

        if (preg_match('/\s/u', $alt) === 0 && MediaName::tryFrom((string) preg_replace(self::EXTENSION, '', $alt))?->value === $media->name) {
            return AltStanding::FileName;
        }

        return AltStanding::Described;
    }
}
