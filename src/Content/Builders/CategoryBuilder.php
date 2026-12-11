<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Models\Category;

/**
 * @extends Builder<Category>
 */
final class CategoryBuilder extends Builder
{
    /**
     * The categories of the articles of one collection.
     */
    public function ofCollection(string $collection): self
    {
        return $this->where('collection', $collection);
    }

    /**
     * The category with this name, in any capitals.
     */
    public function named(CategoryName $name): self
    {
        return $this->where('name_key', $name->key());
    }

    /**
     * The category with this key in an address of the site.
     */
    public function withSlug(string $slug): self
    {
        return $this->where('slug', $slug);
    }

    /**
     * The order of the editor: by place, the first made first for the same place.
     */
    public function inOrder(): self
    {
        return $this->orderBy('position')->orderBy('id');
    }

    /**
     * Every category with the count of its articles that are not deleted, as articles_count.
     */
    public function withArticleCounts(): self
    {
        return $this->withCount('articles');
    }

    /**
     * Counts per category the articles visitors see (PageBuilder::onSite()), as `articles_count`.
     */
    public function withArticlesOnSite(): self
    {
        return $this->withCount(['articles' => static fn (PageBuilder $articles): PageBuilder => $articles->onSite()]);
    }

    /**
     * The id of the category with this slug, null while there is none.
     */
    public function idWithSlug(string $slug): ?int
    {
        $id = $this->withSlug($slug)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The slugs these categories hold.
     *
     * @return list<string>
     */
    public function slugs(): array
    {
        /** @var list<string> $slugs */
        $slugs = $this->orderBy('slug')->pluck('slug')->all();

        return $slugs;
    }

    /**
     * The highest place these categories hold; null without a category.
     */
    public function highestPosition(): ?int
    {
        $position = $this->max('position');

        return is_numeric($position) ? (int) $position : null;
    }

    /**
     * Categories to change together, in the order of their ids, after the articles they hold (a fixed order: pages by
     * id, then categories by id), so two changes of one list wait for each other.
     */
    public function lockedForChange(): self
    {
        return $this->orderBy('id')->lockForUpdate();
    }

    /**
     * Categories an article gets, read with a shared lock in the order of their ids after the article, so a category
     * is not taken away while an article gets it.
     *
     * @param  list<int>  $ids
     */
    public function lockedForUse(array $ids): self
    {
        return $this->whereKey(array_values(array_unique($ids)))->orderBy('id')->sharedLock();
    }

    /**
     * The ids of these categories, in the order of the query.
     *
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values($this->pluck('id')->map(intval(...))->all());
    }
}
