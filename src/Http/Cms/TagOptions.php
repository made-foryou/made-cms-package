<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\TagSummary;

/**
 * The tags of the site as options to tick: the window of a row, the basics of a page and the screen Tags show them the
 * same way, with the name in lower case a script searches and the count of pages that carry each.
 */
final class TagOptions
{
    /**
     * @param  list<TagSummary>  $tags
     * @param  list<int>  $ticked  the ids of the tags that start ticked
     * @return list<array{id: int, name: string, search: string, pages: string, checked: bool}>
     */
    public static function of(array $tags, string $locale, array $ticked = []): array
    {
        return array_map(static fn (TagSummary $tag): array => [
            'id' => $tag->id,
            'name' => $tag->name,
            'search' => mb_strtolower($tag->name),
            'pages' => self::pages($tag->pages, $locale),
            'checked' => in_array($tag->id, $ticked, true),
        ], $tags);
    }

    /**
     * "1 pagina", "3 pagina's": how many pages carry a tag.
     */
    public static function pages(int $count, string $locale): string
    {
        return trans_choice('made-cms-package::pages.tags.pages', $count, ['count' => $count], $locale);
    }
}
