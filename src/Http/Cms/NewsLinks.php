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

    public static function create(): string
    {
        return self::url('made-cms-package.news.create');
    }

    public static function store(): string
    {
        return self::url('made-cms-package.news.store');
    }

    private static function url(string $route): string
    {
        return request()->getBaseUrl().route($route, [], false);
    }
}
