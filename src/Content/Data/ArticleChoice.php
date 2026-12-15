<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\ArticleState;

/**
 * An article a link can go to: its id, its title as stored, its address, its word and the moment it appeared (null
 * until its first publication).
 */
final readonly class ArticleChoice
{
    public function __construct(
        public int $id,
        public string $title,
        public ?PagePath $path,
        public ArticleState $state,
        public ?CarbonImmutable $datedAt,
    ) {}
}
