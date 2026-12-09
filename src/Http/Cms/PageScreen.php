<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Models\Page;

/**
 * The screen a page belongs to: Pagina's for a page of the tree, Nieuws for an article of a collection. Who may edit a
 * page in the edit shell and on the site is who opens that screen, and the shell goes back to it.
 */
final class PageScreen
{
    /**
     * The screens a page is edited from.
     *
     * @var list<Screen>
     */
    public const array SCREENS = [Screen::Pages, Screen::News];

    public static function of(Page $page): Screen
    {
        return $page->collection === null ? Screen::Pages : Screen::News;
    }

    /**
     * The name of the route of the screen of one page: the screen of a page of the tree, or of an article. The cards
     * both share (Google, a shared link, the versions) go back to it after saving.
     */
    public static function route(Page $page): string
    {
        return self::of($page) === Screen::Pages ? 'made-cms-package.pages.show' : 'made-cms-package.news.show';
    }

    /**
     * Where the edit shell goes back to: the screen of a page of the tree, the news screen for an article.
     */
    public static function url(Page $page): string
    {
        return $page->collection === null ? PageLinks::show($page) : self::news();
    }

    /**
     * Where the planned publication of a page is changed: the basics of a page of the tree, the news screen for an
     * article.
     */
    public static function schedule(Page $page): string
    {
        return $page->collection === null ? PageLinks::basics($page) : self::news();
    }

    private static function news(): string
    {
        return request()->getBaseUrl().route('made-cms-package.screens.'.Screen::News->value, [], false);
    }
}
