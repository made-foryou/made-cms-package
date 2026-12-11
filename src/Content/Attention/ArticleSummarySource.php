<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Attention;

use Made\CmsPackage\Content\Actions\MeasurePageMeta;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Page;

/**
 * An article without a summary: the list of the site, Google and a shared link show the opening of its text instead.
 * An article Google shows without a text either asks once, for its description in Google (MetaDescriptionSource).
 */
final readonly class ArticleSummarySource implements AttentionSource
{
    public function items(Page $page, AttentionContext $context): array
    {
        if ($page->collection === null || trim((string) $page->summary) !== '') {
            return [];
        }

        $measure = MeasurePageMeta::run($page);

        if ($measure->shown() && $measure->description->missing) {
            return [];
        }

        return [new AttentionItem(AttentionReason::ArticleSummaryMissing, AttentionSeverity::Low)];
    }
}
