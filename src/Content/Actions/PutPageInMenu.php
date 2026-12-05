<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

final class PutPageInMenu
{
    use AsAction;

    public function __construct(private readonly Menus $menus) {}

    /**
     * Puts a page last in a menu the site names next to the main menu; a page that is in it already keeps its place.
     * The main menu is no such menu: it follows the tree (in_menu).
     *
     * @param  int|null  $after  the page it comes right after instead; last when that page is not in the menu
     *
     * @throws UnknownMenu
     */
    public function handle(Page $page, string $menu, ?int $after = null): void
    {
        $this->menus->find($menu);

        DB::transaction(function () use ($page, $menu, $after): void {
            Page::query()->lockedForChange([$page->id])->get();

            $rows = MenuItem::query()->inMenu($menu)->lockedForChange()->get(['id', 'page_id']);

            if ($rows->contains('page_id', $page->id)) {
                return;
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
                return;
            }

            $order = array_values(MenuItem::query()->inMenu($menu)->ofPagesNotDeleted()->inMenuOrder()->pluck('page_id')->map(intval(...))->all());
            $place = array_search($after, $order, true);

            if ($place === false) {
                return;
            }

            $order = array_values(array_filter($order, static fn (int $id): bool => $id !== $page->id));
            array_splice($order, $place + 1, 0, [$page->id]);
            RenumberMenu::run($menu, $order);
        });
    }
}
