<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Menus\Menus;

/**
 * A list of the search of the pages screen in which an editor ticks options: a page matches a list when it answers to
 * one of the options ticked there. The value is also the key of the list in the address of the screen.
 */
enum PageFacet: string
{
    case Status = 'status';
    case Menu = 'menu';
    case Type = 'type';
    case Tags = 'tags';

    /**
     * The options a page answers to in this list: the word of its pill (PageState), the menus it is in (the main menu
     * by its switch, another by its row; no menu when it is in none), its page type (no type for an ordinary page) and
     * the ids of its tags.
     *
     * @return list<string>
     */
    public function optionsOf(PageNode $node, OtherMenus $menus, PageTags $tags): array
    {
        return match ($this) {
            self::Status => [PageState::of($node->status, $node->hidden)->value],
            self::Menu => self::menusOf($node, $menus),
            self::Type => [$node->type ?? PageSearch::NO_TYPE],
            self::Tags => array_map(strval(...), $tags->idsOf($node->id)),
        };
    }

    /**
     * @return list<string>
     */
    private static function menusOf(PageNode $node, OtherMenus $menus): array
    {
        $keys = [...($node->inMenu ? [Menus::MAIN] : []), ...$menus->menusOf($node->id)];

        return $keys === [] ? [PageSearch::NO_MENU] : $keys;
    }
}
