<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The image open on the screen Alt-teksten (OpenAltOverview): where it stands, the places it is on, the text around
 * it, a proposed alt text and its place in the round.
 */
final readonly class AltPanel
{
    /**
     * @param  MediaPlaces  $places  the places it is on, never on a page in the bin
     * @param  string|null  $around  the text around it on its first page (FindTextAroundImage)
     * @param  AltTextSuggestion|null  $suggestion  only for an image without an alt text
     * @param  AltRoundPlace|null  $place  null for an image that is not in the round of the filter: it opens on its own
     */
    public function __construct(
        public AltRow $row,
        public MediaPlaces $places,
        public ?string $around,
        public ?AltTextSuggestion $suggestion,
        public ?AltRoundPlace $place,
    ) {}
}
