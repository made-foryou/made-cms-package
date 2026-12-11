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
     * @param  PagePath|null  $path  its address; null for a deleted article
     * @param  CarbonImmutable|null  $datedAt  the moment it first appeared; null while it never did
     * @param  int|null  $authorId  the editor who wrote it; null for none, or one visitors do not see
     * @param  RenderedImage|null  $photo  as an Image field renders it
     * @param  string|null  $summary  its own, else the opening of its text; null for neither
     * @param  int  $words  of the running text a visitor sees, for the time it takes to read
     * @param  bool  $featured  whether it stands at the top of the overview, above newer articles
     * @param  CategoryDescription|null  $category  null for none
     * @param  OverviewPage|null  $overview  the page it hangs under; null once that page is gone
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?PagePath $path,
        public ?CarbonImmutable $datedAt,
        public ?int $authorId,
        public ?array $photo,
        public ?string $summary,
        public int $words,
        public bool $featured,
        public ?CategoryDescription $category,
        public ?OverviewPage $overview,
    ) {}
}
