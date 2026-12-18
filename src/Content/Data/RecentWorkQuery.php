<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What an editor changed last: whose work, which kinds Http lets them open (the pages of the tree, the articles), and
 * how many at most.
 */
final readonly class RecentWorkQuery
{
    public function __construct(
        public int $editorId,
        public bool $pages,
        public bool $articles,
        public int $limit,
    ) {}
}
