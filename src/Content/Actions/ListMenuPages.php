<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;

final class ListMenuPages
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * A menu of the site, with only the published pages visitors see; deleted pages are never in it.
     *
     * The main menu follows the tree: the pages with the menu switch on, in menu order, the pages under them as their
     * submenu. A draft, a hidden page or a page outside the menu takes the pages under it along.
     *
     * Another menu (made-cms-package.menus) is one level: its pages in its own order, without the pages under them.
     *
     * @throws UnknownMenu for a menu the site does not name
     */
    public function handle(string $menu = Menus::MAIN): PageTree
    {
        if ($menu === Menus::MAIN) {
            return ListPages::run()->siteMenu();
        }

        $this->menus->find($menu);

        return ListPages::run()->listed(ListOtherMenus::run()->pagesIn($menu))->published()->visible();
    }
}
