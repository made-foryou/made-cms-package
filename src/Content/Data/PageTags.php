<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The tags of the pages that are not deleted, each in the order of the names (ListPageTags): a tag without such a
 * page is left out.
 */
final readonly class PageTags
{
    /**
     * @param  list<TagSummary>  $tags  every tag in use, in the order of their names
     * @param  array<int, list<int>>  $pages  per page id the ids of its tags, in the order of their names
     */
    public function __construct(
        public array $tags,
        public array $pages,
    ) {}

    /**
     * @return list<TagSummary>
     */
    public function all(): array
    {
        return $this->tags;
    }

    public function isEmpty(): bool
    {
        return $this->tags === [];
    }

    public function find(int $tagId): ?TagSummary
    {
        foreach ($this->tags as $tag) {
            if ($tag->id === $tagId) {
                return $tag;
            }
        }

        return null;
    }

    /**
     * The tags of a page in the order of their names; none for a page without tags or a deleted page.
     *
     * @return list<TagSummary>
     */
    public function of(int $pageId): array
    {
        $ids = $this->pages[$pageId] ?? [];

        return array_values(array_filter($this->tags, static fn (TagSummary $tag): bool => in_array($tag->id, $ids, true)));
    }

    /**
     * The ids of the tags of a page in the order of their names; none for a page without tags or a deleted page.
     *
     * @return list<int>
     */
    public function idsOf(int $pageId): array
    {
        return $this->pages[$pageId] ?? [];
    }

    /**
     * @return list<string>
     */
    public function namesOf(int $pageId): array
    {
        return array_map(static fn (TagSummary $tag): string => $tag->name, $this->of($pageId));
    }
}
