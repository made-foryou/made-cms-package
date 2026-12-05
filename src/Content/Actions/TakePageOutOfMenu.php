<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

final class TakePageOutOfMenu
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * Takes a page out of a menu the site names next to the main menu; the pages after it close up. A page that is
     * not in it stays out.
     *
     * @throws UnknownMenu
     */
    public function handle(Page $page, string $menu): void
    {
        $this->menus->find($menu);

        DB::transaction(function () use ($page, $menu): void {
            Page::query()->lockedForChange([$page->id])->get();
            MenuItem::query()->inMenu($menu)->lockedForChange()->get(['id']);

            if (MenuItem::query()->inMenu($menu)->ofPage($page)->delete() === 0) {
                return;
            }

            RenumberMenu::run($menu, array_values(MenuItem::query()->inMenu($menu)->inMenuOrder()->pluck('page_id')->map(intval(...))->all()));
        });
    }
}
