<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Data\PagesOverview;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Enums\PageFilter;

final class OpenPagesOverview
{
    use AsAction;

    /**
     * The pages screen: every page, the pages of the other menus, what it asks for attention, the pages of every filter
     * over the whole site, the tags of the pages and the part of the tree the search shows. A page matches when it is in
     * the filter and its name, its address or one of its tags holds the text, whatever the capitals; the tree keeps the
     * pages above it, so its place stays clear.
     */
    public function handle(PageSearch $search): PagesOverview
    {
        $tree = ListPages::run();
        $menus = ListOtherMenus::run();
        $attention = ListAttentionByPage::run();
        $tags = ListPageTags::run();
        $pages = $tree->flatten();

        $filtered = [];

        foreach (PageFilter::cases() as $filter) {
            $filtered[$filter->value] = array_values(array_filter($pages, static fn (PageNode $node): bool => $filter->matches($node, $attention)));
        }

        $matches = array_values(array_map(
            static fn (PageNode $node): int => $node->id,
            array_filter($filtered[$search->filter->value], fn (PageNode $node): bool => $this->holds($node, $search->text, $tags)),
        ));

        return new PagesOverview(
            tree: $tree,
            shown: $search->isFiltered() ? $tree->keeping(static fn (PageNode $node): bool => in_array($node->id, $matches, true)) : $tree,
            matches: $matches,
            search: $search,
            attention: $attention,
            filtered: $filtered,
            inSiteMenu: self::inSomeMenu($tree, $menus),
            menus: $menus,
            tags: $tags,
        );
    }

    /**
     * How many pages the site shows in at least one of its menus: the main menu or another.
     */
    private static function inSomeMenu(PageTree $tree, OtherMenus $menus): int
    {
        $ids = array_map(static fn (PageNode $node): int => $node->id, $tree->siteMenu()->flatten());

        foreach ($menus->pages as $pages) {
            array_push($ids, ...array_map(static fn (PageNode $node): int => $node->id, $tree->listed($pages)->published()->visible()->roots));
        }

        return count(array_unique($ids));
    }

    private function holds(PageNode $node, string $text, PageTags $tags): bool
    {
        if ($text === '' || mb_stripos($node->title, $text) !== false || ($node->path !== null && mb_stripos($node->path->value, $text) !== false)) {
            return true;
        }

        foreach ($tags->namesOf($node->id) as $tag) {
            if (mb_stripos($tag, $text) !== false) {
                return true;
            }
        }

        return false;
    }
}
