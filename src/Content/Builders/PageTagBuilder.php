<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

/**
 * @extends Builder<PageTag>
 */
final class PageTagBuilder extends Builder
{
    public function ofPage(Page|int $page): self
    {
        return $this->where('page_id', $page instanceof Page ? $page->id : $page);
    }

    public function ofTag(Tag|int $tag): self
    {
        return $this->where('tag_id', $tag instanceof Tag ? $tag->id : $tag);
    }

    /**
     * @param  list<int>  $ids
     */
    public function ofTags(array $ids): self
    {
        return $this->whereIn('tag_id', $ids);
    }

    /**
     * Only the rows of pages that are not deleted: a deleted page keeps its tags until it is pruned, so restoring it
     * gives them back.
     */
    public function ofPagesNotDeleted(): self
    {
        return $this->whereHas('page');
    }

    /**
     * The ids of the pages these rows give a tag, each once and in order.
     *
     * @return list<int>
     */
    public function pageIds(): array
    {
        return array_values(array_unique($this->orderBy('page_id')->pluck('page_id')->map(intval(...))->all()));
    }

    /**
     * The ids of the tags these rows give, each once and in order.
     *
     * @return list<int>
     */
    public function tagIds(): array
    {
        return array_values(array_unique($this->orderBy('tag_id')->pluck('tag_id')->map(intval(...))->all()));
    }
}
