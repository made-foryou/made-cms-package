<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Why a page asks for attention. The CMS says it in words and points the way to what solves it; the reason itself is
 * the fact.
 */
enum AttentionReason: string
{
    case PublicationFailed = 'publication_failed';
    case PublicationOverdue = 'publication_overdue';
    case StaleDraft = 'stale_draft';
    case MetaDescriptionMissing = 'meta_description_missing';
    case MetaTitleTooLong = 'meta_title_too_long';
    case MetaDescriptionTooLong = 'meta_description_too_long';
    case MetaTitleShared = 'meta_title_shared';
    case ImageWithoutAlt = 'image_without_alt';
    case ManyH1 = 'many_h1';
    case BrokenLink = 'broken_link';
    case Empty = 'empty';
    case ArticlePhotoMissing = 'article_photo_missing';
    case ArticlePhotoWithoutAlt = 'article_photo_without_alt';
    case ArticleSummaryMissing = 'article_summary_missing';
    case UnpublishedChanges = 'unpublished_changes';

    /**
     * Whether the reason lets a page stand out in a list of pages (the dot, the filter, the count). Some only its own
     * screen points out: an empty page that was never published (it was just made, and the list says it in its own
     * words), an article without a photo or a summary (the list of the news shows the photo, and Google its own
     * description), and the changes of an article that wait in its draft (the list says so in its own words, and after
     * a few days that is StaleDraft).
     */
    public function showsInLists(): bool
    {
        return match ($this) {
            self::Empty, self::ArticlePhotoMissing, self::ArticleSummaryMissing, self::UnpublishedChanges => false,
            default => true,
        };
    }
}
