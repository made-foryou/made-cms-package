<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Models\Tag;

/**
 * @extends Builder<Tag>
 */
final class TagBuilder extends Builder
{
    /**
     * The tag with this name, in any capitals.
     */
    public function named(TagName $name): self
    {
        return $this->where('key', $name->key());
    }

    /**
     * Only the tags a page that is not deleted has: a tag without one is left out of every list.
     */
    public function inUse(): self
    {
        return $this->whereHas('pageTags', static fn (PageTagBuilder $rows): PageTagBuilder => $rows->ofPagesNotDeleted());
    }

    /**
     * Every tag with the count of its pages that are not deleted, as pages_count.
     */
    public function withPageCounts(): self
    {
        return $this->withCount(['pageTags as pages_count' => static fn (PageTagBuilder $rows): PageTagBuilder => $rows->ofPagesNotDeleted()]);
    }

    /**
     * By name without capitals, the first tag first for the same name.
     */
    public function inNameOrder(): self
    {
        return $this->orderByRaw('lower(name)')->orderBy('id');
    }

    /**
     * Tags a page gets, read with a shared lock in the order of their ids after the page (a fixed order: pages by id,
     * then tags by id), so a tag is not taken away or put together while a page gets it.
     *
     * @param  list<int>  $ids
     */
    public function lockedForUse(array $ids): self
    {
        return $this->whereKey(array_values(array_unique($ids)))->orderBy('id')->sharedLock();
    }

    /**
     * Tags to change, in the order of their ids after the pages that have them.
     *
     * @param  list<int>  $ids
     */
    public function lockedForChange(array $ids): self
    {
        return $this->whereKey(array_values(array_unique($ids)))->orderBy('id')->lockForUpdate();
    }
}
