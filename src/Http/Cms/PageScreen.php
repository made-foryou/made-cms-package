<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Support\Facades\Lang;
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

    /** The card "Publiceren" on the screen of an article, where its publication is planned. */
    public const string PUBLICATION = 'made-cms-publiceren';

    public static function of(Page $page): Screen
    {
        return self::ofCollection($page->collection);
    }

    /**
     * The same for a page of which only the collection is known; null for a page of the tree.
     */
    public static function ofCollection(?string $collection): Screen
    {
        return $collection === null ? Screen::Pages : Screen::News;
    }

    /**
     * The name of the route of the screen that lists the page: the pages, or the news for an article. Deleting and
     * restoring a page go back to it.
     */
    public static function index(Page $page): string
    {
        return self::of($page) === Screen::Pages ? 'made-cms-package.screens.pages' : 'made-cms-package.screens.news';
    }

    /**
     * A text about a page on its screen, such as a notice or a refusal: in the words of an article (news.*) where they
     * say something else, key by key, else in those of a page (pages.*), as CardWords does for the cards.
     *
     * @param  array<string, string>  $replace
     */
    public static function text(Screen $screen, string $key, array $replace = []): string
    {
        $own = 'made-cms-package::news.'.$key;

        return (string) __($screen === Screen::News && Lang::has($own) ? $own : 'made-cms-package::pages.'.$key, $replace);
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
     * Where the edit shell goes back to: the screen of the page of the tree or of the article.
     */
    public static function url(Page $page): string
    {
        return $page->collection === null ? PageLinks::show($page) : NewsLinks::show($page);
    }

    /**
     * Where the planned publication of a page is changed: the basics of a page of the tree, the card "Publiceren" of an
     * article.
     */
    public static function schedule(Page $page): string
    {
        return $page->collection === null ? PageLinks::basics($page) : NewsLinks::show($page).'#'.self::PUBLICATION;
    }
}
