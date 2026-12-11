<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Page;

/**
 * The news screen (OpenNewsOverview): the overview page of the collection, its articles in three groups in their order,
 * what they ask for attention, the options of the lists Status and Categorie over the whole collection, what the
 * search finds, the deleted articles that can come back and the categories.
 */
final readonly class NewsOverview
{
    /**
     * @param  Page|null  $overviewPage  the page that lists the articles on the site; null before a page has its type
     * @param  list<ListedArticle>  $upcoming  what is not on the site yet: planned by their moment, then drafts last changed first
     * @param  list<ListedArticle>  $featured  what is on the site and featured, newest first
     * @param  list<ListedArticle>  $live  what else is on the site, newest first
     * @param  NewsSearch  $search  as it is applied: every status once, in the order of the options
     * @param  list<PageSearchOption>  $options  the options of the list Status, each with its articles over the whole collection
     * @param  list<ListedArticle>  $found  what the search finds, in the order of the groups; empty while it finds every article
     * @param  DeletedPages  $deleted  the deleted articles of the collection, whatever the search
     * @param  Categories  $categories  the categories of the collection in their own order, with their articles
     * @param  list<PageSearchOption>  $categoryOptions  the options of the list Categorie: the slugs of the categories in
     *                                                   their order, then NewsSearch::NO_CATEGORY while articles have none;
     *                                                   empty without a category
     */
    public function __construct(
        public ?Page $overviewPage,
        public array $upcoming,
        public array $featured,
        public array $live,
        public PagesAttention $attention,
        public NewsSearch $search,
        public array $options,
        public array $found,
        public DeletedPages $deleted,
        public Categories $categories,
        public array $categoryOptions,
    ) {}

    /**
     * Every article, in the order of the groups.
     *
     * @return list<ListedArticle>
     */
    public function all(): array
    {
        return [...$this->upcoming, ...$this->featured, ...$this->live];
    }

    public function total(): int
    {
        return count($this->upcoming) + count($this->featured) + count($this->live);
    }

    /**
     * @return list<ListedArticle>
     */
    public function inState(ArticleState $state): array
    {
        return array_values(array_filter($this->all(), static fn (ListedArticle $article): bool => $article->state === $state));
    }

    /**
     * The featured articles, also those not on the site yet: what the switch Uitgelicht finds.
     *
     * @return list<ListedArticle>
     */
    public function withFeatured(): array
    {
        return array_values(array_filter($this->all(), static fn (ListedArticle $article): bool => $article->featured));
    }

    /**
     * The articles that ask attention in a list.
     *
     * @return list<ListedArticle>
     */
    public function withAttention(): array
    {
        return array_values(array_filter($this->all(), fn (ListedArticle $article): bool => ! $this->attention->of($article->id)->isEmpty()));
    }

    /**
     * The articles with changes in a draft: a live one that editors changed since, or one never published that holds them.
     *
     * @return list<ListedArticle>
     */
    public function withChanges(): array
    {
        return array_values(array_filter($this->all(), static fn (ListedArticle $article): bool => $article->hasDraft));
    }

    /**
     * The editors a row may name: who wrote an article and who changed it last, each once.
     *
     * @return list<int>
     */
    public function editors(): array
    {
        $ids = [];

        foreach ($this->all() as $article) {
            array_push($ids, ...array_filter([$article->authorId, $article->updatedBy], is_int(...)));
        }

        return array_values(array_unique($ids));
    }
}
