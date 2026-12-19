<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What the attention sources may know about the other pages of the site and how each page does in Google
 * (MakeAttentionContext), worked out once for a list of pages or for one page, so no source reads the other pages or
 * measures a page itself.
 */
final readonly class AttentionContext
{
    /**
     * @param  array<int, list<string>>  $sharedTitles  by the id of a page Google shows, the names of the other pages
     *                                                  Google shows with the same title in Google, by name
     * @param  array<int, PageMetaMeasure>  $measures  by the id of every page the context is made from, how it does in
     *                                                 Google (MeasurePageMeta); of a page read with forMeta() only its
     *                                                 title and whether Google shows it hold
     */
    public function __construct(
        public array $sharedTitles = [],
        public array $measures = [],
    ) {}

    /**
     * The names of the other pages Google shows with the same title as this page, none when its title is its own.
     *
     * @return list<string>
     */
    public function sharingTitleWith(int $pageId): array
    {
        return $this->sharedTitles[$pageId] ?? [];
    }

    /**
     * How the page does in Google, measured once when the context was made; null for a page it was not made from.
     */
    public function measureOf(int $pageId): ?PageMetaMeasure
    {
        return $this->measures[$pageId] ?? null;
    }
}
