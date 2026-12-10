<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Carbon\CarbonImmutable;

/**
 * How an article stands for visitors, in one word: what the pill on the news screen says, the options of the list
 * Status and the group an article is in. A page of the tree has PageState, which knows hidden but not planned.
 */
enum ArticleState: string
{
    case Live = 'live';
    case Planned = 'planned';
    case Draft = 'draft';

    /**
     * An article on the site stays live while the publication of its draft is planned; one that was never published is
     * planned once a moment is chosen.
     */
    public static function of(PageStatus $status, ?CarbonImmutable $publishAt): self
    {
        return match (true) {
            $status === PageStatus::Published => self::Live,
            $publishAt !== null => self::Planned,
            default => self::Draft,
        };
    }

    /**
     * Whether the article was taken off the site: it is not published, yet a publication gave it its date (only
     * PutDraftLive gives one before ChangeArticleDate can change it). A fact next to the one word, which stays draft or
     * planned, so the pill and the list Status keep three options.
     */
    public static function takenOff(PageStatus $status, ?CarbonImmutable $datedAt): bool
    {
        return $status !== PageStatus::Published && $datedAt !== null;
    }

    /**
     * Whether a page stood on the site: it is published, or it is an article taken off the site. The one rule for an
     * address visitors may have kept, so it gets a redirect when it moves or goes, and for a page whose publication is
     * not its first.
     */
    public static function wasOnSite(PageStatus $status, ?CarbonImmutable $datedAt): bool
    {
        return $status === PageStatus::Published || self::takenOff($status, $datedAt);
    }

    /**
     * Whether visitors see the article: only a live one.
     */
    public function isOnSite(): bool
    {
        return $this === self::Live;
    }
}
