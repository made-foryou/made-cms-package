<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

final class PutPageInMenu
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * Puts a page last in a menu the site names next to the main menu and hands it back; a page that is in it already
     * keeps its place. The main menu is no such menu: it follows the tree (in_menu).
     *
     * @param  Page|int  $page  the page, or its id as an editor chose it
     * @param  int|null  $after  the page it comes right after instead; last when that page is not in the menu
     *
     * @throws UnknownMenu
     * @throws PageNotFound for a page that is deleted or not there, and for an article of a collection
     */
    public function handle(Page|int $page, string $menu, ?int $after = null): Page
    {
        $this->menus->find($menu);
        $id = $page instanceof Page ? $page->id : $page;

        return DB::transaction(function () use ($id, $menu, $after): Page {
            $page = Page::query()->lockedForChange([$id])->first();

            // An article of a collection is never in a menu: for the menus it is not there.
            if ($page === null || $page->trashed() || $page->collection !== null) {
                throw PageNotFound::id($id);
            }

            $rows = MenuItem::query()->inMenu($menu)->lockedForChange()->get(['id', 'page_id']);

            if ($rows->contains('page_id', $page->id)) {
                return $page;
            }

            $now = now();

            // Two requests that put the page in at once: the unique index keeps one row, without a refusal that would
            // abort the transaction on PostgreSQL.
            MenuItem::query()->insertOrIgnore([
                'menu' => $menu,
                'page_id' => $page->id,
                'position' => (MenuItem::query()->inMenu($menu)->highestPosition() ?? -1) + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($after === null) {
                return $page;
            }

            $order = array_values(MenuItem::query()->inMenu($menu)->ofPagesNotDeleted()->inMenuOrder()->pluck('page_id')->map(intval(...))->all());
            $place = array_search($after, $order, true);

            if ($place === false) {
                return $page;
            }

            $order = array_values(array_filter($order, static fn (int $id): bool => $id !== $page->id));
            array_splice($order, $place + 1, 0, [$page->id]);
            RenumberMenu::run($menu, $order);

            return $page;
        });
    }
}
