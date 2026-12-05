<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\EditableStrip;
use Made\CmsPackage\Content\Data\EditableStrips;
use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\Words;

/**
 * The end of the wizard (design 15.6): the page is ready as a draft, and the way to fill it: with the strips it starts
 * with, when its type gave it strips.
 */
final class PageCreatedResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  PageTree  $pages  every page of the site
     * @param  EditableStrips  $strips  the strips the page starts with (ListEditableStrips)
     * @param  Menus  $menus  the menus the site names next to the main menu
     * @param  OtherMenus  $otherMenus  the pages in those menus (ListOtherMenus)
     */
    public static function make(Editor $editor, array $screens, Page $page, PageTree $pages, EditableStrips $strips, Menus $menus, OtherMenus $otherMenus): Response
    {
        $labels = array_map(static fn (EditableStrip $strip): string => $strip->label, $strips->strips);
        $parent = $page->parent_id === null ? null : $pages->find($page->parent_id);
        $t = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.created.'.$key, $replace);

        return Shell::respond('made-cms-package-launcher::cms.pages.created', $editor, $screens, Screen::Pages, [
            'title' => $page->title,
            'text' => $t('text', [
                'path' => (string) $page->route?->path,
                'place' => $parent === null ? $t('root') : $t('under', ['parent' => $parent->title]),
                'menu' => self::menus($page, $menus, $otherMenus, $t),
            ]),
            'tip' => $labels === [] ? $t('tip.text') : $t('tip.with_strips', ['strips' => Arr::join($labels, ', ', $t('and'))]),
            'indexUrl' => PageLinks::index(),
            'showUrl' => PageLinks::show($page),
            'editUrl' => PageLinks::edit($page),
        ], $pages, $page);
    }

    /**
     * The menus the new page went in, last in each: "achteraan in het hoofdmenu en Footermenu", or in none.
     *
     * @param  callable(string, array<string, string>): string  $t
     */
    private static function menus(Page $page, Menus $menus, OtherMenus $otherMenus, callable $t): string
    {
        $names = $page->in_menu ? [$t('main_menu', [])] : [];

        foreach ($menus->all() as $menu) {
            if (in_array($page->id, $otherMenus->pagesIn($menu->key), true)) {
                $names[] = $menu->name;
            }
        }

        return $names === [] ? $t('out_of_menu', []) : $t('in_menu', ['menus' => Words::list($names, (string) __('made-cms-package::media.and'))]);
    }
}
