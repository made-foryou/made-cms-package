<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\DeletedCategory;
use Made\CmsPackage\Content\Data\RenamedCategory;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Http\Cms\NewsLinks;

/**
 * Where the screen Categorieën goes after a change: back at the card of the category that was added or renamed, or of
 * the category it went into, which says once what happened; back at the list after a category was taken away, which
 * says it above the list; and back at the card of a category whose new name another one has, which asks whether the
 * two go together. That question lives in the address (ShowCategoriesRequest), so Annuleren is a link without it.
 */
final class CategoriesRedirect
{
    /** The flash with what an editor did to a category right before. */
    private const string DONE = 'made-cms-package.categories_done';

    private const array DONE_KINDS = ['added', 'renamed', 'merged', 'deleted'];

    /**
     * The error bag of the forms of a category, so only its card shows a refusal.
     */
    public static function errors(int $categoryId): string
    {
        return 'category-'.$categoryId;
    }

    /**
     * The error bag of the field of a new category.
     */
    public static function newErrors(): string
    {
        return 'category-new';
    }

    public static function added(Category $category): RedirectResponse
    {
        return self::done(NewsLinks::categories($category->id), 'added', $category->id, $category->name, '', 0);
    }

    public static function renamed(RenamedCategory $renamed): RedirectResponse
    {
        return self::done(
            NewsLinks::categories($renamed->category->id),
            $renamed->merged ? 'merged' : 'renamed',
            $renamed->category->id,
            $renamed->from,
            $renamed->category->name,
            $renamed->articles,
        );
    }

    /**
     * Back at the list, which says where the articles went: to another category, or to none (`to` empty).
     */
    public static function deleted(DeletedCategory $deleted): RedirectResponse
    {
        return self::done(NewsLinks::categories(), 'deleted', null, $deleted->name, $deleted->destination->name ?? '', $deleted->articles);
    }

    /**
     * Back at the card of the category, which asks whether it goes into the category that has the typed name.
     */
    public static function askMerge(int $categoryId, string $name, int $intoId): RedirectResponse
    {
        return redirect()->to(NewsLinks::categories($categoryId, ['merge' => $categoryId, 'into' => $intoId, 'name' => $name]));
    }

    /**
     * What an editor did to a category right before, once: added, renamed or merged (with the card it goes back to) or
     * taken away (without one).
     *
     * @return array{done: 'added'|'renamed'|'merged'|'deleted', category: int|null, from: string, to: string, articles: int}|null
     */
    public static function justDone(Request $request): ?array
    {
        $done = $request->hasSession() ? $request->session()->get(self::DONE) : null;

        if (! is_array($done) || ! in_array($done['done'] ?? null, self::DONE_KINDS, true)
            || ! is_string($done['from'] ?? null) || ! is_string($done['to'] ?? null) || ! is_int($done['articles'] ?? null)
            || ! (is_int($done['category'] ?? null) || ($done['category'] ?? null) === null)) {
            return null;
        }

        return ['done' => $done['done'], 'category' => $done['category'], 'from' => $done['from'], 'to' => $done['to'], 'articles' => $done['articles']];
    }

    /**
     * @param  'added'|'renamed'|'merged'|'deleted'  $done
     */
    private static function done(string $url, string $done, ?int $categoryId, string $from, string $to, int $articles): RedirectResponse
    {
        return redirect()->to($url)->with(self::DONE, [
            'done' => $done,
            'category' => $categoryId,
            'from' => $from,
            'to' => $to,
            'articles' => $articles,
        ]);
    }
}
