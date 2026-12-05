<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\MenuItem;

final class RenumberMenu
{
    use AsAction;

    /**
     * Gives the pages of a menu the places 0, 1, 2… in the given order. A page that keeps its place is not touched.
     *
     * @param  list<int>  $pageIds  the pages of the menu in their new order
     */
    public function handle(string $menu, array $pageIds): void
    {
        foreach ($pageIds as $position => $pageId) {
            MenuItem::query()->inMenu($menu)->ofPage($pageId)->where('position', '!=', $position)->toBase()->update(['position' => $position]);
        }
    }
}
