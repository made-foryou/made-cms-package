<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What an editor tells about an article to create.
 *
 * @param  string  $collection  the key of its collection
 * @param  string|null  $slug  the last segment of the address; null or blank makes it from the title
 * @param  int|null  $photoId  a file of the media library it shows in the list of articles, or none
 * @param  string|null  $summary  as the editor typed it (ArticleSummary), empty for none
 * @param  int|null  $categoryId  a category of its collection, or none
 * @param  int|null  $editorId  the editor who creates it and writes it; null when that is not known
 */
final readonly class NewArticle
{
    public function __construct(
        public string $collection,
        public string $title,
        public ?string $slug = null,
        public ?int $photoId = null,
        public ?string $summary = null,
        public ?int $categoryId = null,
        public ?int $editorId = null,
    ) {}
}
