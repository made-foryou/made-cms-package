<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Attention;

use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\PagePlace;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;

/**
 * The photo of an article (PagePlace::Photo): the list of the site and the top of the article show it, so an article
 * without one asks for it, and one whose photo has no alt text by the rule of the library (MediaBuilder::withoutAlt)
 * asks for that. It reads the places of the files without an alt text the page has loaded, never the file itself.
 */
final readonly class ArticlePhotoSource implements AttentionSource
{
    public function items(Page $page, AttentionContext $context): array
    {
        if ($page->collection === null) {
            return [];
        }

        if ($page->photo_id === null) {
            return [new AttentionItem(AttentionReason::ArticlePhotoMissing, AttentionSeverity::Medium)];
        }

        $withoutAlt = $page->usagesWithoutAlt->contains(static fn (MediaUsage $usage): bool => $usage->version === UsageVersion::Page
            && $usage->field === PagePlace::Photo->value
            && $usage->media_id === $page->photo_id);

        return $withoutAlt ? [new AttentionItem(AttentionReason::ArticlePhotoWithoutAlt, AttentionSeverity::Medium, ['media' => $page->photo_id])] : [];
    }
}
