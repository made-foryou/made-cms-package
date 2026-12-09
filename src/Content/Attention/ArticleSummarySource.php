<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Attention;

use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Page;

/**
 * An article without a summary: the list of the site shows the opening of its text instead.
 */
final readonly class ArticleSummarySource implements AttentionSource
{
    public function items(Page $page, AttentionContext $context): array
    {
        if ($page->collection === null || trim((string) $page->summary) !== '') {
            return [];
        }

        return [new AttentionItem(AttentionReason::ArticleSummaryMissing, AttentionSeverity::Low)];
    }
}
