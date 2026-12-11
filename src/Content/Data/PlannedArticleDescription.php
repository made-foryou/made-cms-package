<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;

/**
 * A planned article as a visitor may see it before it appears, to show as "binnenkort": its title, the moment it is
 * planned to appear, its photo and its category. Never its text, summary, author or address: the address answers 404
 * until then.
 *
 * @phpstan-import-type RenderedImage from MediaFile
 */
final readonly class PlannedArticleDescription
{
    /**
     * @param  string  $title  with the asterisks of its emphasis
     * @param  RenderedImage|null  $photo  as an Image field renders it
     * @param  CategoryDescription|null  $category  null for none
     */
    public function __construct(
        public int $id,
        public string $title,
        public CarbonImmutable $publishAt,
        public ?array $photo,
        public ?CategoryDescription $category,
    ) {}
}
