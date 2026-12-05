<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\InvalidMenuPosition;
use Made\CmsPackage\Content\Exceptions\PageNotInMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

final class MovePageInMenu
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * Puts a page at another place in a menu the site names next to the main menu, among the pages of the menu that
     * are not deleted, as the pages screen shows them; the others close up. The tree of the site stays as it is.
     *
     * @param  int  $position  0 for the first place
     *
     * @throws UnknownMenu
     * @throws PageNotInMenu
     * @throws InvalidMenuPosition
     */
    public function handle(Page $page, string $menu, int $position): void
    {
        $this->menus->find($menu);

        DB::transaction(function () use ($page, $menu, $position): void {
            Page::query()->lockedForChange([$page->id])->get();
            MenuItem::query()->inMenu($menu)->lockedForChange()->get(['id']);

            $order = MenuItem::query()->inMenu($menu)->ofPagesNotDeleted()->inMenuOrder()->pluck('page_id')->map(intval(...))->all();

            if (! in_array($page->id, $order, true)) {
                throw PageNotInMenu::for($page, $menu);
            }

            $others = array_values(array_filter($order, static fn (int $id): bool => $id !== $page->id));

            if ($position < 0 || $position > count($others)) {
                throw InvalidMenuPosition::for($page, $menu, $position, count($others));
            }

            array_splice($others, $position, 0, [$page->id]);
            RenumberMenu::run($menu, $others);
        });
    }
}
