<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\PageStatus;

/**
 * The page an article hangs under, the overview page of its collection: for the breadcrumb of the article and the
 * item of the menu that stands for it. Whether a visitor may follow it is up to its status.
 */
final readonly class OverviewPage
{
    public function __construct(
        public int $id,
        public string $title,
        public ?PagePath $path,
        public PageStatus $status,
    ) {}
}
