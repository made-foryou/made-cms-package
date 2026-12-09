<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;

/**
 * The day an article is dated, as an editor chose it: only its calendar date counts, as it reads in its own time zone,
 * never its time.
 */
final readonly class ArticleDate
{
    public function __construct(
        public CarbonImmutable $day,
        public ?int $editorId = null,
    ) {}
}
