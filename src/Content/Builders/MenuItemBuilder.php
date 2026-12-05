<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

/**
 * @extends Builder<MenuItem>
 */
final class MenuItemBuilder extends Builder
{
    public function inMenu(string $menu): self
    {
        return $this->where('menu', $menu);
    }

    public function ofPage(Page|int $page): self
    {
        return $this->where('page_id', $page instanceof Page ? $page->id : $page);
    }

    /**
     * Only the rows of pages that are not deleted: a deleted page keeps its rows until it is pruned, so restoring it
     * puts it back in its menus.
     */
    public function ofPagesNotDeleted(): self
    {
        return $this->whereHas('page');
    }

    /**
     * The order of a menu: by place, the first row for the same place first.
     */
    public function inMenuOrder(): self
    {
        return $this->orderBy('position')->orderBy('id');
    }

    /**
     * The rows of a menu to change together, in the order of their ids, after the pages they change (a fixed order:
     * pages by id, then the rows of a menu), so two changes of one menu wait for each other.
     */
    public function lockedForChange(): self
    {
        return $this->orderBy('id')->lockForUpdate();
    }

    /**
     * The highest place these rows hold; null without a row.
     */
    public function highestPosition(): ?int
    {
        $position = $this->max('position');

        return is_numeric($position) ? (int) $position : null;
    }
}
