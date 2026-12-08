<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\Menu as SiteMenu;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Site;

/**
 * The wizard for a new page (design 15.3–15.5): its type when the site defines page types, its name and address,
 * then its place.
 */
final class NewPageResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  PageTree  $parents  the pages the new page may lie under
     * @param  int|null  $parentId  the parent chosen beforehand, from "Page below"
     * @param  list<PageType>  $types  the page types a new page can get (ListOfferedPageTypes); without them the wizard does not ask the type
     * @param  Menus  $menus  the menus the site names next to the main menu, a switch each
     * @param  string  $type  the page type chosen beforehand, from the news screen; only one of $types counts
     */
    public static function make(Editor $editor, array $screens, PageTree $parents, ?int $parentId, array $types, Menus $menus, string $type = ''): Response
    {
        $options = $parents->flatten();
        $chosen = $parentId !== null && $parents->find($parentId) !== null ? $parentId : null;
        $offered = array_map(static fn (PageType $offer): string => $offer->key(), $types);

        return Shell::respond('made-cms-package-launcher::cms.pages.create', $editor, $screens, Screen::Pages, [
            'storeUrl' => PageLinks::store(),
            'indexUrl' => PageLinks::index(),
            'host' => Site::host(),
            'chosen' => $chosen,
            'chosenType' => in_array($type, $offered, true) ? $type : '',
            'types' => array_map(static fn (PageType $type): array => [
                'key' => $type->key(),
                'label' => $type->label(),
                'description' => $type->description(),
            ], $types),
            'parents' => array_map(static fn (PageNode $node): array => [
                'id' => $node->id,
                'title' => $node->title,
                // The address the new page gets under it, without its own slug: "" under the home page.
                'prefix' => $node->path === null || $node->path->isHome() ? '' : $node->path->value,
                'depth' => $node->depth,
            ], $options),
            // A switch per menu the site names next to the main menu, off: a new page goes last in each one switched on.
            'menuSwitches' => array_map(static fn (SiteMenu $menu): array => [
                'name' => 'menus['.$menu->key.']',
                'switchId' => 'made-cms-menu-'.$menu->key,
                'switchOld' => 'menus.'.$menu->key,
                'label' => (string) __('made-cms-package::pages.new.place.menu', ['menu' => $menu->name]),
                'hint' => (string) __('made-cms-package::pages.new.place.in_menu_hint'),
                'checked' => false,
            ], $menus->all()),
        ]);
    }
}
