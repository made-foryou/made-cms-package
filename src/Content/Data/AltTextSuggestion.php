<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\SuggestionOrigin;

/**
 * A proposed alt text for an image, and where it comes from, so a screen can say so.
 */
final readonly class AltTextSuggestion
{
    public function __construct(
        public string $text,
        public SuggestionOrigin $origin,
    ) {}
}
