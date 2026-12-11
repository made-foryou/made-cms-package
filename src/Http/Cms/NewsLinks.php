<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Models\Page;

/**
 * The urls of the news screen and its steps, without scheme and host and with the base path of apps in a subdirectory.
 * A search on the screen goes through NewsAddress.
 */
final class NewsLinks
{
    public static function index(): string
    {
        return self::url('made-cms-package.screens.news');
    }

    /**
     * The row of an article on the news screen.
     */
    public static function row(int $article): string
    {
        return self::index().'#made-cms-bericht-'.$article;
    }

    /**
     * The screen of one article.
     */
    public static function show(Page|int $article): string
    {
        return request()->getBaseUrl().route('made-cms-package.news.show', ['page' => $article instanceof Page ? $article->id : $article], false);
    }

    /**
     * Where the card "De basis" of an article saves.
     */
    public static function update(Page $article): string
    {
        return request()->getBaseUrl().route('made-cms-package.news.update', ['page' => $article->id], false);
    }

    /**
     * Where the card "In de lijst" of an article saves.
     */
    public static function listing(Page $article): string
    {
        return request()->getBaseUrl().route('made-cms-package.news.listing', ['page' => $article->id], false);
    }

    /**
     * Where the card "Publiceren" of an article publishes it, now.
     */
    public static function publish(Page $article): string
    {
        return self::ofArticle('made-cms-package.news.publish', $article);
    }

    /**
     * Where the card "Publiceren" of an article plans its publication, or takes the plan away (DELETE).
     */
    public static function schedule(Page $article): string
    {
        return self::ofArticle('made-cms-package.news.schedule', $article);
    }

    /**
     * Where the card "Publiceren" of an article takes it off the site.
     */
    public static function offline(Page $article): string
    {
        return self::ofArticle('made-cms-package.news.offline', $article);
    }

    /**
     * Where the star of a row and the switch of the card "Publiceren" feature an article, or take it off.
     */
    public static function featured(Page|int $article): string
    {
        return request()->getBaseUrl().route('made-cms-package.news.featured', ['page' => $article instanceof Page ? $article->id : $article], false);
    }

    /**
     * Where the card "Publiceren" of an article changes its date.
     */
    public static function date(Page $article): string
    {
        return self::ofArticle('made-cms-package.news.date', $article);
    }

    public static function create(): string
    {
        return self::url('made-cms-package.news.create');
    }

    public static function store(): string
    {
        return self::url('made-cms-package.news.store');
    }

    /**
     * The screen Categorieën, at a category when one is given, with what its card opens in the address when given.
     *
     * @param  array<string, int|string>  $query
     */
    public static function categories(?int $categoryId = null, array $query = []): string
    {
        return self::url('made-cms-package.news.categories.index', $query).($categoryId === null ? '' : '#'.self::categoryCard($categoryId));
    }

    /**
     * The card of a category on the screen Categorieën, the place a change of it goes back to.
     */
    public static function categoryCard(int $categoryId): string
    {
        return 'made-cms-categorie-'.$categoryId;
    }

    /**
     * The field of a new category on the screen Categorieën, the place a refusal of it goes back to.
     */
    public static function newCategoryField(): string
    {
        return 'made-cms-categorie-nieuw';
    }

    public static function storeCategory(): string
    {
        return self::url('made-cms-package.news.categories.store');
    }

    /**
     * Where the screen Categorieën renames a category, or puts it together with the category of that name.
     */
    public static function renameCategory(int $categoryId): string
    {
        return self::url('made-cms-package.news.categories.update', ['category' => $categoryId]);
    }

    /**
     * Where the list of the screen Categorieën puts a category at another place.
     */
    public static function moveCategory(int $categoryId): string
    {
        return self::url('made-cms-package.news.categories.position', ['category' => $categoryId]);
    }

    /**
     * Where the screen Categorieën takes a category away.
     */
    public static function deleteCategory(int $categoryId): string
    {
        return self::url('made-cms-package.news.categories.destroy', ['category' => $categoryId]);
    }

    private static function ofArticle(string $route, Page $article): string
    {
        return request()->getBaseUrl().route($route, ['page' => $article->id], false);
    }

    /**
     * @param  array<string, int|string>  $parameters
     */
    private static function url(string $route, array $parameters = []): string
    {
        return request()->getBaseUrl().route($route, $parameters, false);
    }
}
