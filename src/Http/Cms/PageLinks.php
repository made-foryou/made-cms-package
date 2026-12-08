<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Responses\PageRedirect;

/**
 * The urls of the pages screen, without scheme and host and with the base path of apps in a subdirectory.
 */
final class PageLinks
{
    /**
     * The pages screen, with a search when one is given (PagesAddress).
     *
     * @param  array<string, string|list<string>>  $query
     */
    public static function index(array $query = []): string
    {
        return self::url('made-cms-package.screens.pages').($query === [] ? '' : '?'.self::query($query));
    }

    /**
     * A query as a form of the browser sends it: a list as `key[]=value` for each value, in its order, where route()
     * would number them (`key[0]=value`).
     *
     * @param  array<string, string|list<string>>  $query
     */
    public static function query(array $query): string
    {
        $parts = [];

        foreach ($query as $key => $value) {
            foreach (is_array($value) ? $value : [$value] as $one) {
                $parts[] = urlencode(is_array($value) ? $key.'[]' : $key).'='.urlencode($one);
            }
        }

        return implode('&', $parts);
    }

    /**
     * The new page, under a parent chosen beforehand ("Page below") or with a page type chosen beforehand (the news
     * screen before its overview page exists).
     */
    public static function create(?int $parentId = null, ?string $type = null): string
    {
        return self::url('made-cms-package.pages.create', array_filter(['parent' => $parentId, 'type' => $type], static fn (int|string|null $value): bool => $value !== null));
    }

    public static function store(): string
    {
        return self::url('made-cms-package.pages.store');
    }

    public static function show(Page|int $page): string
    {
        return self::url('made-cms-package.pages.show', ['page' => self::id($page)]);
    }

    public static function update(Page $page): string
    {
        return self::url('made-cms-package.pages.update', ['page' => $page->id]);
    }

    public static function meta(Page $page): string
    {
        return self::url('made-cms-package.pages.meta', ['page' => $page->id]);
    }

    /**
     * Where the card "Hoe je link gedeeld wordt" saves the image of a shared link to the page.
     */
    public static function shareImage(Page $page): string
    {
        return self::url('made-cms-package.pages.share-image', ['page' => $page->id]);
    }

    /**
     * Where the tree of the pages screen moves a page.
     */
    public static function move(Page|int $page): string
    {
        return self::url('made-cms-package.pages.position', ['page' => self::id($page)]);
    }

    /**
     * Where "Pagina toevoegen" in the block of a menu puts a page in that menu.
     */
    public static function addToMenu(string $menu): string
    {
        return self::url('made-cms-package.pages.menus.add', ['menu' => $menu]);
    }

    /**
     * Where "Uit het menu" in the block of a menu takes a page out of it.
     */
    public static function removeFromMenu(Page|int $page, string $menu): string
    {
        return self::url('made-cms-package.pages.menus.remove', ['page' => self::id($page), 'menu' => $menu]);
    }

    /**
     * Where the window of a row on the pages screen saves the tags of a page.
     */
    public static function tags(Page|int $page): string
    {
        return self::url('made-cms-package.pages.tags', ['page' => self::id($page)]);
    }

    /**
     * The screen Tags, at a tag when one is given, with a question of that tag in the address when one is given.
     *
     * @param  array<string, int|string>  $query
     */
    public static function tagsScreen(?int $tagId = null, array $query = []): string
    {
        return self::url('made-cms-package.pages.tags.index', $query).($tagId === null ? '' : '#'.self::tagCard($tagId));
    }

    /**
     * The card of a tag on the screen Tags, the place a change of it goes back to.
     */
    public static function tagCard(int $tagId): string
    {
        return 'made-cms-tag-'.$tagId;
    }

    /**
     * Where the screen Tags renames a tag, or puts it together with the tag of that name.
     */
    public static function renameTag(int $tagId): string
    {
        return self::url('made-cms-package.pages.tags.update', ['tag' => $tagId]);
    }

    /**
     * Where the screen Tags takes a tag off every page and away.
     */
    public static function deleteTag(int $tagId): string
    {
        return self::url('made-cms-package.pages.tags.destroy', ['tag' => $tagId]);
    }

    /**
     * Where the list of a menu next to the main menu moves a page in that menu.
     */
    public static function moveInMenu(Page|int $page, string $menu): string
    {
        return self::url('made-cms-package.pages.menus.position', ['page' => self::id($page), 'menu' => $menu]);
    }

    /**
     * Where the card Weghalen hides a page from visitors or shows it again.
     */
    public static function visibility(Page $page): string
    {
        return self::url('made-cms-package.pages.visibility', ['page' => $page->id]);
    }

    public static function destroy(Page $page): string
    {
        return self::url('made-cms-package.pages.destroy', ['page' => $page->id]);
    }

    public static function duplicate(Page $page): string
    {
        return self::url('made-cms-package.pages.duplicate', ['page' => $page->id]);
    }

    /**
     * The card "De basis" on the screen of a page, where its publication is planned.
     */
    public static function basics(Page $page): string
    {
        return self::show($page).'#'.PageRedirect::BASICS;
    }

    /**
     * Where "Toch nu publiceren" in the basics puts the draft of a page with a planned publication live at once.
     */
    public static function publishNow(Page $page): string
    {
        return self::url('made-cms-package.pages.publish.now', ['page' => $page->id]);
    }

    public static function restore(Page|int $page): string
    {
        return self::url('made-cms-package.pages.restore', ['page' => self::id($page)]);
    }

    /**
     * Where the card "Wat er eerder gebeurde" puts a version of the page back as its draft.
     */
    public static function restoreVersion(Page $page, int $number): string
    {
        return self::url('made-cms-package.pages.versions.restore', ['page' => $page->id, 'version' => $number]);
    }

    /**
     * The edit shell: the page in the edit mode of the site, in a frame of the CMS; with a strip, opened with that
     * strip chosen.
     */
    public static function edit(Page|int $page, ?string $strip = null): string
    {
        $url = self::url('made-cms-package.pages.edit', ['page' => self::id($page)]);

        return $strip === null ? $url : $url.'?'.http_build_query(['strip' => $strip]);
    }

    /**
     * The edit shell opened at the overview Koppen, for an editor who chooses the level of a heading; anyone else gets
     * the opbouw.
     */
    public static function headings(Page $page): string
    {
        return self::edit($page).'?'.http_build_query(['view' => 'headings']);
    }

    private static function id(Page|int $page): int
    {
        return $page instanceof Page ? $page->id : $page;
    }

    /**
     * @param  array<string, int|string>  $parameters
     */
    private static function url(string $route, array $parameters = []): string
    {
        return request()->getBaseUrl().route($route, $parameters, false);
    }
}
