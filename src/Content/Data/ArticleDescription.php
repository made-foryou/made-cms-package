<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;

/**
 * An article as the site shows it, next to its strips: in the list of articles and above the article itself.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 */
final readonly class ArticleDescription
{
    /**
     * @param  string  $title  with the asterisks of its emphasis
     * @param  CarbonImmutable|null  $datedAt  the moment it first appeared; null while it never did
     * @param  int|null  $authorId  the editor who wrote it; null for none, or one visitors do not see
     * @param  RenderedImage|null  $photo  as an Image field renders it
     * @param  string|null  $summary  its own, else the opening of its text; null for neither
     * @param  int  $words  of the running text a visitor sees, for the time it takes to read
     */
    public function __construct(
        public string $title,
        public ?CarbonImmutable $datedAt,
        public ?int $authorId,
        public ?array $photo,
        public ?string $summary,
        public int $words,
    ) {}
}
