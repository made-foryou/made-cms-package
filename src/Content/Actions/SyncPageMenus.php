<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

final class SyncPageMenus
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * Puts a page in exactly these menus of the ones the site names next to the main menu: last in a menu it joins,
     * out of a menu it leaves, its place kept in a menu it stays in. A key the site does not name is passed over, and
     * a menu the site no longer names keeps the page.
     *
     * @param  list<string>  $menus
     */
    public function handle(Page $page, array $menus): void
    {
        $current = MenuItem::query()->ofPage($page)->pluck('menu')->all();

        foreach ($this->menus->all() as $menu) {
            $wanted = in_array($menu->key, $menus, true);
            $there = in_array($menu->key, $current, true);

            if ($wanted && ! $there) {
                PutPageInMenu::run($page, $menu->key);
            } elseif (! $wanted && $there) {
                TakePageOutOfMenu::run($page, $menu->key);
            }
        }
    }
}
