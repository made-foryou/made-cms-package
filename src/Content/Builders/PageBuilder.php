<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

/**
 * @extends Builder<Page>
 */
final class PageBuilder extends Builder
{
    public function published(): self
    {
        return $this->where('status', PageStatus::Published);
    }

    public function draft(): self
    {
        return $this->where('status', PageStatus::Draft);
    }

    /**
     * The articles a visitor finds in a list of the site (ListArticles, ListSiteCategories): published and not hidden.
     * "On the site" is the status, never the date: an article taken off the site keeps its date.
     */
    public function onSite(): self
    {
        return $this->published()->visible();
    }

    /**
     * The pages visitors see: in the menu, the sitemap and Google as far as their other switches go.
     */
    public function visible(): self
    {
        return $this->where('hidden', false);
    }

    /**
     * The pages hidden from visitors: their address still reaches them, but nothing lists them.
     */
    public function hidden(): self
    {
        return $this->where('hidden', true);
    }

    /**
     * The pages Google may show, as far as their own switch goes; a hidden page gets noindex whatever it says.
     */
    public function indexable(): self
    {
        return $this->where('indexable', true);
    }

    /**
     * The pages with only what the measure of a page in Google needs (MeasurePageMeta, MakeAttentionContext) and their
     * addresses: a list that compares titles never needs the strips, which can be large.
     */
    public function forMeta(): self
    {
        return $this->select(['id', 'title', 'status', 'hidden', 'indexable', 'meta_title', 'meta_description'])->with('route');
    }

    /**
     * The articles with what the measure of an article in Google needs and their addresses: the description it gets
     * without one of its own is its summary, else the opening of its published text (MakeFallbackDescription), so
     * unlike forMeta() this reads the published strips, never the draft.
     */
    public function forArticleMeta(): self
    {
        return $this->select(['id', 'title', 'collection', 'status', 'hidden', 'indexable', 'meta_title', 'meta_description', 'summary', 'strips', 'dated_at'])->with('route');
    }

    /**
     * The pages with only their names and their addresses, for the rules of robots.txt that may not keep Google away
     * from a page (FindRobotsRuleConflicts).
     */
    public function forAddresses(): self
    {
        return $this->select(['id', 'title'])->with('route');
    }

    /**
     * The pages with only what their place in the sitemap needs (ListSitemapRows) and their last publication, its
     * lastmod; an article its title, collection and date too, as the tree of the pages gives those of a page.
     */
    public function forSitemap(): self
    {
        return $this->select(['id', 'title', 'collection', 'status', 'hidden', 'indexable', 'in_sitemap', 'published_at', 'dated_at']);
    }

    /**
     * The pages whose switch keeps them in the sitemap; a page Google may not show or a hidden page stays out anyway.
     */
    public function inSitemap(): self
    {
        return $this->where('in_sitemap', true);
    }

    /**
     * The page whose address is the given path.
     */
    public function atPath(PagePath $path): self
    {
        return $this->whereRelation('route', 'path', '=', $path->value);
    }

    /**
     * Most recently edited pages first, for "continue where you were"; of two changes at the same moment the newest row.
     */
    public function recentlyEdited(): self
    {
        return $this->orderByDesc('updated_at')->orderByDesc('id');
    }

    /**
     * The pages one editor changed last (updated_by): what someone else changed after them is theirs.
     */
    public function editedBy(int $editorId): self
    {
        return $this->where('updated_by', $editorId);
    }

    /**
     * The pages of the tree, the menus and the pages screen: every page that is no article of a collection.
     */
    public function inTree(): self
    {
        return $this->whereNull('collection');
    }

    /**
     * The articles of the collections, or of one collection.
     */
    public function articles(?string $collection = null): self
    {
        return $collection === null ? $this->whereNotNull('collection') : $this->where('collection', $collection);
    }

    /**
     * The articles of one category.
     */
    public function inCategory(int $categoryId): self
    {
        return $this->where('category_id', $categoryId);
    }

    /**
     * The articles without a category.
     */
    public function withoutCategory(): self
    {
        return $this->whereNull('category_id');
    }

    /**
     * The articles an editor put at the top of the overview (SetArticleFeatured).
     */
    public function featured(): self
    {
        return $this->where('featured', true);
    }

    /**
     * The featured articles before the others, each part in the order that follows (newestFirst() on the site). The
     * column is never null, so a descending order puts them first on every database alike.
     */
    public function featuredFirst(): self
    {
        return $this->orderByDesc('featured');
    }

    /**
     * Articles newest first by the day they appeared, then the highest id; one without that date last, on every database
     * alike (PostgreSQL puts null first in a descending order). The order of the news on the site (ListArticles).
     */
    public function newestFirst(): self
    {
        return $this->orderByRaw('case when dated_at is null then 1 else 0 end')->orderByDesc('dated_at')->orderByDesc('id');
    }

    /**
     * The drafts whose publication is planned: what ArticleState calls planned. A published page with a planned change
     * of its draft is live, not planned.
     */
    public function planned(): self
    {
        return $this->draft()->whereNotNull('publish_at');
    }

    /**
     * The first planned moment first, then the lowest id.
     */
    public function soonestFirst(): self
    {
        return $this->orderBy('publish_at')->orderBy('id');
    }

    /**
     * The pages with only what a visitor may see of a planned article (ListPlannedArticles): the strips, the summary
     * and the draft never leave the database before the article appears.
     */
    public function forPlannedList(): self
    {
        return $this->select(['id', 'title', 'publish_at', 'photo_id', 'category_id']);
    }

    /**
     * The pages of a page type of the site.
     */
    public function ofType(string $type): self
    {
        return $this->where('type', $type);
    }

    /**
     * The pages at the top of the site, without a parent; the home page is one of them.
     */
    public function roots(): self
    {
        return $this->whereNull('parent_id');
    }

    /**
     * The pages directly under a page; the root pages for none.
     */
    public function childrenOf(?Page $parent): self
    {
        return $parent === null ? $this->roots() : $this->where('parent_id', $parent->id);
    }

    /**
     * The order of the menu among pages with the same parent.
     */
    public function inMenuOrder(): self
    {
        return $this->orderBy('position')->orderBy('id');
    }

    /**
     * Deleted pages whose deletion is not later than the moment, oldest first: what pruning removes.
     */
    public function trashedBefore(CarbonImmutable $moment): self
    {
        return $this->onlyTrashed()->where('deleted_at', '<=', $moment)->orderBy('deleted_at');
    }

    /**
     * Pages planned to go live at or before the moment, the earliest first: what made-cms:publish-scheduled publishes.
     */
    public function dueForPublication(CarbonImmutable $moment): self
    {
        return $this->where('publish_at', '<=', $moment)->orderBy('publish_at')->orderBy('id');
    }

    /**
     * Most recently deleted pages first; of one moment, the last made first.
     */
    public function recentlyDeleted(): self
    {
        return $this->orderByDesc('deleted_at')->orderByDesc('id');
    }

    /**
     * Pages to change together, deleted ones too, locked in the order of their ids: two changes that lock some of the
     * same pages this way wait for each other instead of each holding what the other needs.
     *
     * @param  list<int>  $ids
     */
    public function lockedForChange(array $ids): self
    {
        /** @var self $query */
        $query = $this->withTrashed();

        return $query->whereKey(array_values(array_unique($ids)))->orderBy('id')->lockForUpdate();
    }

    /**
     * The ids of these pages, in the order of the query.
     *
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values($this->pluck('id')->map(intval(...))->all());
    }
}
