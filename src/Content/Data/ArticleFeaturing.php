<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * Whether an article stands at the top of the overview of the site, as an editor chose it.
 */
final readonly class ArticleFeaturing
{
    public function __construct(
        public bool $featured,
        public ?int $editorId = null,
    ) {}
}
