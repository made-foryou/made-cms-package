<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The pages in the menus the site names next to the main menu, deleted pages left out: per menu the ids of its pages
 * in its order, drafts and hidden pages included, as the CMS shows them (ListOtherMenus).
 */
final readonly class OtherMenus
{
    /**
     * @param  array<string, list<int>>  $pages  per key of a menu, in the order of the config
     */
    public function __construct(public array $pages) {}

    /**
     * The ids of the pages in a menu, in its order; none for a menu the site does not name.
     *
     * @return list<int>
     */
    public function pagesIn(string $menu): array
    {
        return $this->pages[$menu] ?? [];
    }

    /**
     * The keys of the menus a page is in, in the order of the config.
     *
     * @return list<string>
     */
    public function menusOf(int $page): array
    {
        return array_keys(array_filter($this->pages, static fn (array $ids): bool => in_array($page, $ids, true)));
    }

    /**
     * Whether a page is in at least one of these menus.
     */
    public function holds(int $page): bool
    {
        return $this->menusOf($page) !== [];
    }
}
