<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;

/**
 * What the head of an article tells Google and an app next to its meta: the moment it first appeared, its last
 * publication, the author a visitor sees (an editor id) and its category.
 */
final readonly class ArticleHead
{
    /**
     * @param  CarbonImmutable|null  $datedAt  the moment the article first appeared; null while it never did
     * @param  CarbonImmutable|null  $publishedAt  the moment it was last published; null while it never was
     * @param  int|null  $authorId  the editor a visitor sees as its author; null for none
     * @param  CategoryDescription|null  $category  null for none, also for one that is gone
     */
    public function __construct(
        public ?CarbonImmutable $datedAt,
        public ?CarbonImmutable $publishedAt,
        public ?int $authorId,
        public ?CategoryDescription $category,
    ) {}
}
