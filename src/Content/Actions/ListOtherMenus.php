<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;

final class ListOtherMenus
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * The pages in each menu the site names next to the main menu, in its order, deleted pages left out. A key the site
     * no longer names is left out as well: its rows stay until a page leaves it.
     */
    public function handle(): OtherMenus
    {
        $pages = [];

        foreach ($this->menus->all() as $menu) {
            $pages[$menu->key] = [];
        }

        if ($pages === []) {
            return new OtherMenus([]);
        }

        $items = MenuItem::query()->whereIn('menu', array_keys($pages))->ofPagesNotDeleted()->inMenuOrder()->get(['menu', 'page_id']);

        foreach ($items as $item) {
            $pages[$item->menu][] = $item->page_id;
        }

        return new OtherMenus($pages);
    }
}
