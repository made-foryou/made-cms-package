<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\PageStatus;

/**
 * A page or an article an editor changed last, as facts: Http makes the words, the pill and the link.
 *
 * @param  string|null  $collection  the collection of an article; null for a page of the tree
 */
final readonly class RecentWork
{
    public function __construct(
        public int $id,
        public string $title,
        public ?string $collection,
        public PageStatus $status,
        public bool $hidden,
        public ?CarbonImmutable $publishAt,
        public CarbonImmutable $updatedAt,
    ) {}
}
