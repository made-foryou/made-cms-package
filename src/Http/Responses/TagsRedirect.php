<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\DeletedTag;
use Made\CmsPackage\Content\Data\RenamedTag;
use Made\CmsPackage\Http\Cms\PageLinks;

/**
 * Where the screen Tags goes after a change: back at the card of the tag that was renamed, or of the tag it went into,
 * which says once what happened; back at the list after a tag was taken away, which says it above the list; and back at
 * the card of a tag whose new name another tag has, which asks whether the two go together.
 */
final class TagsRedirect
{
    /** The flash with what an editor did to a tag right before. */
    private const string DONE = 'made-cms-package.tags_done';

    /** The flash with the name another tag has, which the card of the tag asks to put together with it. */
    private const string MERGE = 'made-cms-package.tags_merge';

    /**
     * The error bag of the form of a tag, so only its card shows a refusal.
     */
    public static function errors(int $tagId): string
    {
        return 'tag-'.$tagId;
    }

    public static function renamed(RenamedTag $renamed): RedirectResponse
    {
        return redirect()->to(PageLinks::tagsScreen($renamed->tag->id))->with(self::DONE, [
            'done' => $renamed->merged ? 'merged' : 'renamed',
            'tag' => $renamed->tag->id,
            'from' => $renamed->from,
            'to' => $renamed->tag->name,
            'pages' => 0,
        ]);
    }

    /**
     * Back at the list; a tag that was gone already says nothing.
     */
    public static function deleted(?DeletedTag $deleted): RedirectResponse
    {
        $redirect = redirect()->to(PageLinks::tagsScreen());

        return $deleted === null ? $redirect : $redirect->with(self::DONE, [
            'done' => 'deleted',
            'tag' => null,
            'from' => $deleted->name,
            'to' => '',
            'pages' => $deleted->pages,
        ]);
    }

    /**
     * Back at the card of the tag, which asks whether it goes into the tag that has the typed name.
     */
    public static function askMerge(int $tagId, string $name, int $intoId): RedirectResponse
    {
        return redirect()->to(PageLinks::tagsScreen($tagId))->with(self::MERGE, ['tag' => $tagId, 'name' => $name, 'into' => $intoId]);
    }

    /**
     * What an editor did to a tag right before, once: renamed or merged (with the card it goes back to) or deleted.
     *
     * @return array{done: 'renamed'|'merged'|'deleted', tag: int|null, from: string, to: string, pages: int}|null
     */
    public static function justDone(Request $request): ?array
    {
        $done = $request->hasSession() ? $request->session()->get(self::DONE) : null;

        if (! is_array($done) || ! in_array($done['done'] ?? null, ['renamed', 'merged', 'deleted'], true)
            || ! is_string($done['from'] ?? null) || ! is_string($done['to'] ?? null) || ! is_int($done['pages'] ?? null)
            || ! (is_int($done['tag'] ?? null) || ($done['tag'] ?? null) === null)) {
            return null;
        }

        return ['done' => $done['done'], 'tag' => $done['tag'], 'from' => $done['from'], 'to' => $done['to'], 'pages' => $done['pages']];
    }

    /**
     * The tag whose card asks to put it together with another, the name typed and the tag that has it; once.
     *
     * @return array{tag: int, name: string, into: int}|null
     */
    public static function askedMerge(Request $request): ?array
    {
        $merge = $request->hasSession() ? $request->session()->get(self::MERGE) : null;

        if (! is_array($merge) || ! is_int($merge['tag'] ?? null) || ! is_string($merge['name'] ?? null) || ! is_int($merge['into'] ?? null)) {
            return null;
        }

        return ['tag' => $merge['tag'], 'name' => $merge['name'], 'into' => $merge['into']];
    }
}
