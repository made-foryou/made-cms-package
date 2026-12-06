<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagesAttention;
use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Data\PageSearchOption;
use Made\CmsPackage\Content\Data\PagesOverview;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Content\PageTypes\PageTypes;

final class OpenPagesOverview
{
    use AsAction;

    /**
     * The order of the options of the list Status: what visitors see first.
     */
    private const array STATES = [PageState::Live, PageState::Draft, PageState::Hidden];

    public function __construct(private readonly PageTypes $types) {}

    /**
     * The pages screen: every page, the pages of the other menus, what it asks for attention, the pages of every filter
     * over the whole site, the tags of the pages, the options of every list of the search with their pages over the
     * whole site, and the pages the search finds. The search keeps only what the site knows, each once, in the order of
     * the options. A page matches when every filter holds, it answers to one of the options ticked in each list and its
     * name, its address or one of its tags holds the text, whatever the capitals.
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

        $options = $this->options($pages, $menus, $tags);
        $applied = self::applied($search, $options);
        $found = array_values(array_filter($pages, fn (PageNode $node): bool => $this->matches($node, $applied, $menus, $tags, $attention)));
        $matches = array_map(static fn (PageNode $node): int => $node->id, $found);

        return new PagesOverview(
            tree: $tree,
            shown: $applied->isFiltered() ? $tree->keeping(static fn (PageNode $node): bool => in_array($node->id, $matches, true)) : $tree,
            matches: $matches,
            search: $applied,
            attention: $attention,
            filtered: $filtered,
            inSiteMenu: self::inSomeMenu($tree, $menus),
            menus: $menus,
            tags: $tags,
            found: $found,
            options: $options,
        );
    }

    /**
     * Every option of every list with the pages of the whole site that answer to it: every status and every menu even
     * without pages, an ordinary page and every type of the site, then a type the site no longer has that a page still
     * holds, and the tags in use.
     *
     * @param  list<PageNode>  $pages
     * @return array<string, list<PageSearchOption>>
     */
    private function options(array $pages, OtherMenus $menus, PageTags $tags): array
    {
        $counts = [];

        foreach ($pages as $node) {
            foreach (PageFacet::cases() as $facet) {
                foreach ($facet->optionsOf($node, $menus, $tags) as $value) {
                    $counts[$facet->value][$value] = ($counts[$facet->value][$value] ?? 0) + 1;
                }
            }
        }

        $options = [];

        foreach (PageFacet::cases() as $facet) {
            $known = $this->known($facet, $menus, $tags);
            $left = array_values(array_diff(array_map(strval(...), array_keys($counts[$facet->value] ?? [])), $known));
            sort($left, SORT_STRING);

            $options[$facet->value] = array_map(
                static fn (string $value): PageSearchOption => new PageSearchOption($value, $counts[$facet->value][$value] ?? 0),
                [...$known, ...$left],
            );
        }

        return $options;
    }

    /**
     * The options a list offers whether pages answer to them or not, in their order.
     *
     * @return list<string>
     */
    private function known(PageFacet $facet, OtherMenus $menus, PageTags $tags): array
    {
        return match ($facet) {
            PageFacet::Status => array_map(static fn (PageState $state): string => $state->value, self::STATES),
            PageFacet::Menu => [Menus::MAIN, ...array_map(strval(...), array_keys($menus->pages)), PageSearch::NO_MENU],
            PageFacet::Type => [PageSearch::NO_TYPE, ...array_map(static fn (PageType $type): string => $type->key(), $this->types->all())],
            PageFacet::Tags => array_map(static fn (TagSummary $tag): string => (string) $tag->id, $tags->all()),
        };
    }

    /**
     * The search as it is applied: every filter but All once, and per list the options it knows, each once, in the
     * order of the options.
     *
     * @param  array<string, list<PageSearchOption>>  $options
     */
    private static function applied(PageSearch $search, array $options): PageSearch
    {
        $asked = [$search->filter, ...$search->filters];
        $chosen = [];

        foreach (PageFacet::cases() as $facet) {
            $values = $search->chosen($facet);
            $chosen[$facet->value] = array_values(array_map(
                static fn (PageSearchOption $option): string => $option->value,
                array_filter($options[$facet->value], static fn (PageSearchOption $option): bool => in_array($option->value, $values, true)),
            ));
        }

        return new PageSearch(
            text: $search->text,
            filters: array_values(array_filter(PageFilter::cases(), static fn (PageFilter $filter): bool => $filter !== PageFilter::All && in_array($filter, $asked, true))),
            states: array_map(PageState::from(...), $chosen[PageFacet::Status->value]),
            menus: $chosen[PageFacet::Menu->value],
            types: $chosen[PageFacet::Type->value],
            tags: array_map(intval(...), $chosen[PageFacet::Tags->value]),
            filter: $search->filter,
        );
    }

    private function matches(PageNode $node, PageSearch $search, OtherMenus $menus, PageTags $tags, PagesAttention $attention): bool
    {
        foreach ($search->filters as $filter) {
            if (! $filter->matches($node, $attention)) {
                return false;
            }
        }

        foreach (PageFacet::cases() as $facet) {
            $chosen = $search->chosen($facet);

            if ($chosen !== [] && array_intersect($facet->optionsOf($node, $menus, $tags), $chosen) === []) {
                return false;
            }
        }

        return $this->holds($node, $search->text, $tags);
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
