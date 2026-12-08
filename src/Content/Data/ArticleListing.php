<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What an article shows in the list of articles: its photo, a file of the media library or none, and its summary as an
 * editor typed it (ArticleSummary), empty for none.
 */
final readonly class ArticleListing
{
    public function __construct(
        public ?int $photoId,
        public ?string $summary,
        public ?int $editorId = null,
    ) {}
}
