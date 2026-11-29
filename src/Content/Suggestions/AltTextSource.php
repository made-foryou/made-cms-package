<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Made\CmsPackage\Content\Data\AltTextSuggestion;
use Made\CmsPackage\Content\Models\Media;

/**
 * Something that can propose an alt text for an image: its file name now, an AI later (#98). A source only reads;
 * SuggestAltText asks the sources in their order and takes the first proposal that fits.
 */
interface AltTextSource
{
    public function suggest(Media $media): ?AltTextSuggestion;
}
