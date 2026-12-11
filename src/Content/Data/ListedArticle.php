<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\ArticleState;

/**
 * An article in the list of the news screen: the facts its row shows, as ids and moments.
 */
final readonly class ListedArticle
{
    /**
     * @param  string  $title  with its emphasis (`*woord*`)
     * @param  PagePath|null  $path  null for an article without an address
     * @param  bool  $takenOff  whether it was on the site and was taken off it (ArticleState::takenOff())
     * @param  bool  $hasDraft  whether editors changed the article since it was published, or wrote it and never published it
     * @param  bool  $isEmpty  whether the article holds no strip, published or in its draft
     * @param  CarbonImmutable|null  $datedAt  the moment it appeared; null until its first publication
     * @param  CarbonImmutable|null  $publishAt  the moment its draft goes live by itself; null when nothing is planned
     * @param  CarbonImmutable|null  $draftStartedAt  when the draft that is there began; null without one
     * @param  int|null  $updatedBy  the editor who changed it last; null when that is not known
     * @param  int|null  $authorId  the editor who wrote it, also when visitors do not see the name; null without one
     * @param  int|null  $photoId  the file of its photo; null without one
     * @param  bool  $featured  whether it stands at the top of the overview of the site once it is there
     * @param  int|null  $categoryId  its category; null without one
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?PagePath $path,
        public ArticleState $state,
        public bool $takenOff,
        public bool $hasDraft,
        public bool $isEmpty,
        public ?CarbonImmutable $datedAt,
        public ?CarbonImmutable $publishAt,
        public ?CarbonImmutable $draftStartedAt,
        public CarbonImmutable $updatedAt,
        public ?int $updatedBy,
        public ?int $authorId,
        public ?int $photoId,
        public bool $featured,
        public ?int $categoryId,
    ) {}
}
