<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\TagOptions;
use Made\CmsPackage\Support\Locale;

/**
 * The screen Tags under the pages (no design): every tag with its number of pages, a form to rename it and a
 * confirmation to take it off every page. A name another tag has asks on the card whether the two go together.
 */
final class PageTagsResponse
{
    /**
     * @param  list<Screen>  $screens
     * @param  array{done: 'renamed'|'merged'|'deleted', tag: int|null, from: string, to: string, pages: int}|null  $done  what the editor did right before (TagsRedirect)
     * @param  array{tag: int, name: string, into: int}|null  $merge  the tag whose card asks to put it together with another (ShowPageTagsRequest)
     */
    public static function make(Editor $editor, array $screens, PageTags $tags, ?array $done, ?array $merge): Response
    {
        $locale = Locale::launcher();

        return Shell::respond('made-cms-package-launcher::cms.pages.tags', $editor, $screens, Screen::Pages, [
            'indexUrl' => PageLinks::index(),
            'screenUrl' => PageLinks::tagsScreen(),
            'listNotice' => $done !== null && $done['tag'] === null ? self::done($done, $locale) : null,
            'tags' => array_map(static fn (TagSummary $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'pages' => TagOptions::pages($tag->pages, $locale),
                'card' => PageLinks::tagCard($tag->id),
                'field' => 'made-cms-tagnaam-'.$tag->id,
                'errors' => TagsRedirect::errors($tag->id),
                'renameUrl' => PageLinks::renameTag($tag->id),
                'renameLabel' => (string) __('made-cms-package::pages.tags_screen.rename_label', ['tag' => $tag->name], $locale),
                'deleteUrl' => PageLinks::deleteTag($tag->id),
                'deleteQuestion' => trans_choice('made-cms-package::pages.tags_screen.delete_question', $tag->pages, ['tag' => $tag->name, 'count' => $tag->pages], $locale),
                'notice' => $done !== null && $done['tag'] === $tag->id ? self::done($done, $locale) : null,
                'merge' => $merge !== null && $merge['tag'] === $tag->id ? self::merge($tag, $merge, $tags, $locale) : null,
                'cancelUrl' => PageLinks::tagsScreen($tag->id),
            ], $tags->all()),
        ]);
    }

    /**
     * What the editor did right before, in words.
     *
     * @param  array{done: 'renamed'|'merged'|'deleted', tag: int|null, from: string, to: string, pages: int}  $done
     */
    private static function done(array $done, string $locale): string
    {
        return $done['done'] === 'deleted'
            ? trans_choice('made-cms-package::pages.tags_screen.deleted', $done['pages'], ['tag' => $done['from'], 'count' => $done['pages']], $locale)
            : (string) __('made-cms-package::pages.tags_screen.'.$done['done'], ['from' => $done['from'], 'to' => $done['to']], $locale);
    }

    /**
     * The question whether a tag goes into the tag that has the name the editor typed, with that name to send again.
     * A tag of that name that no page has any more is named as typed.
     *
     * @param  array{tag: int, name: string, into: int}  $merge
     * @return array{question: string, name: string}
     */
    private static function merge(TagSummary $tag, array $merge, PageTags $tags, string $locale): array
    {
        $into = $tags->find($merge['into']);
        $pages = $into === null ? 0 : $into->pages;

        return [
            'question' => trans_choice('made-cms-package::pages.tags_screen.merge_question', $pages, [
                'into' => $into === null ? $merge['name'] : $into->name,
                'tag' => $tag->name,
                'count' => $pages,
            ], $locale),
            'name' => $merge['name'],
        ];
    }
}
