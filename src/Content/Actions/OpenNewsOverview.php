<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\Categories;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Data\ListedArticle;
use Made\CmsPackage\Content\Data\NewsOverview;
use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PagesAttention;
use Made\CmsPackage\Content\Data\PageSearchOption;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Page;

final class OpenNewsOverview
{
    use AsAction;

    /**
     * The order of the options of the list Status: what visitors see first.
     */
    private const array STATES = [ArticleState::Live, ArticleState::Planned, ArticleState::Draft];

    /**
     * The news screen: the overview page of the collection and every article of it, in three groups. What is not on the
     * site yet comes first, the planned articles by their moment and then the drafts last changed first; what is on the
     * site follows, the featured articles apart, each newest first by the date of the article and then by id, as visitors
     * see them. The articles are read once with what they ask for attention, and the options of the lists Status and
     * Categorie count the whole collection. An article matches the search when every switch holds, it has one of the
     * ticked statuses and one of the ticked categories, and its title, its address or the name of its category holds
     * the text, whatever the capitals; it is found in the order of the groups. The deleted articles of the collection
     * come along apart from the search, with the address they get back (ListDeletedPages), and so do the categories of
     * the collection (ListCategories).
     */
    public function handle(Collection $collection, NewsSearch $search): NewsOverview
    {
        $articles = array_map(
            self::listed(...),
            Page::query()->articles($collection->key())->with('route')->orderBy('id')->get()->all(),
        );
        $attention = ListAttentionByPage::run($collection->key());
        $upcoming = array_values(array_filter($articles, static fn (ListedArticle $article): bool => ! $article->state->isOnSite()));
        $onSite = array_values(array_filter($articles, static fn (ListedArticle $article): bool => $article->state->isOnSite()));

        usort($upcoming, self::upcomingOrder(...));
        usort($onSite, self::liveOrder(...));

        $featured = array_values(array_filter($onSite, static fn (ListedArticle $article): bool => $article->featured));
        $live = array_values(array_filter($onSite, static fn (ListedArticle $article): bool => ! $article->featured));
        $categories = ListCategories::run($collection->key());
        $categoryOptions = self::categoryOptions($categories);

        $applied = new NewsSearch(
            text: $search->text,
            states: array_values(array_filter(self::STATES, static fn (ArticleState $state): bool => in_array($state, $search->states, true))),
            attention: $search->attention,
            changes: $search->changes,
            featured: $search->featured,
            categories: array_values(array_filter(
                array_map(static fn (PageSearchOption $option): string => $option->value, $categoryOptions),
                static fn (string $value): bool => in_array($value, $search->categories, true),
            )),
        );

        return new NewsOverview(
            overviewPage: FindOverviewPage::run($collection),
            upcoming: $upcoming,
            featured: $featured,
            live: $live,
            attention: $attention,
            search: $applied,
            options: array_map(
                static fn (ArticleState $state): PageSearchOption => new PageSearchOption(
                    $state->value,
                    count(array_filter($articles, static fn (ListedArticle $article): bool => $article->state === $state)),
                ),
                self::STATES,
            ),
            found: $applied->isFiltered()
                ? array_values(array_filter([...$upcoming, ...$featured, ...$live], static fn (ListedArticle $article): bool => self::matches($article, $applied, $attention, $categories)))
                : [],
            deleted: ListDeletedPages::run()->ofCollection($collection->key()),
            categories: $categories,
            categoryOptions: $categoryOptions,
        );
    }

    private static function listed(Page $page): ListedArticle
    {
        return new ListedArticle(
            id: $page->id,
            title: $page->title,
            path: $page->route === null ? null : PagePath::fromString($page->route->path),
            state: ArticleState::of($page->status, $page->publish_at),
            takenOff: ArticleState::takenOff($page->status, $page->dated_at),
            hasDraft: $page->draft_strips !== null,
            isEmpty: CheckPageEmpty::run($page),
            datedAt: $page->dated_at,
            publishAt: $page->publish_at,
            draftStartedAt: $page->draft_started_at,
            updatedAt: CarbonImmutable::instance($page->updated_at ?? now()),
            updatedBy: $page->updated_by,
            authorId: $page->author_id,
            photoId: $page->photo_id,
            featured: $page->featured,
            categoryId: $page->category_id,
        );
    }

    /**
     * The options of the list Categorie: every category in its order with its articles, then the articles without one
     * while there are any. Without a category there is nothing to filter on.
     *
     * @return list<PageSearchOption>
     */
    private static function categoryOptions(Categories $categories): array
    {
        if ($categories->isEmpty()) {
            return [];
        }

        $options = array_map(static fn (CategorySummary $category): PageSearchOption => new PageSearchOption($category->slug, $category->articles), $categories->all);

        return $categories->withoutCategory === 0 ? $options : [...$options, new PageSearchOption(NewsSearch::NO_CATEGORY, $categories->withoutCategory)];
    }

    /**
     * Planned before drafts; the first moment to come first, then the draft changed last, then the lowest id.
     */
    private static function upcomingOrder(ListedArticle $a, ListedArticle $b): int
    {
        return [$a->publishAt === null, $a->publishAt?->getTimestamp() ?? 0, -$a->updatedAt->getTimestamp(), $a->id]
            <=> [$b->publishAt === null, $b->publishAt?->getTimestamp() ?? 0, -$b->updatedAt->getTimestamp(), $b->id];
    }

    /**
     * The newest first by the date of the article, then the highest id; an article without a date last.
     */
    private static function liveOrder(ListedArticle $a, ListedArticle $b): int
    {
        return [$b->datedAt !== null, $b->datedAt?->getTimestamp() ?? 0, $b->id]
            <=> [$a->datedAt !== null, $a->datedAt?->getTimestamp() ?? 0, $a->id];
    }

    private static function matches(ListedArticle $article, NewsSearch $search, PagesAttention $attention, Categories $categories): bool
    {
        $category = $article->categoryId === null ? null : $categories->find($article->categoryId);

        return ($search->states === [] || in_array($article->state, $search->states, true))
            && ($search->categories === [] || in_array($category->slug ?? NewsSearch::NO_CATEGORY, $search->categories, true))
            && (! $search->attention || ! $attention->of($article->id)->isEmpty())
            && (! $search->changes || $article->hasDraft)
            && (! $search->featured || $article->featured)
            && ($search->text === ''
                || mb_stripos($article->title, $search->text) !== false
                || ($article->path !== null && mb_stripos($article->path->value, $search->text) !== false)
                || ($category !== null && mb_stripos($category->name, $search->text) !== false));
    }
}
