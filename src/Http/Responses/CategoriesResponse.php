<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\Categories;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Http\Requests\Content\DeleteCategoryRequest;
use Made\CmsPackage\Support\Locale;

/**
 * The screen Categorieën under Nieuws (design Nieuws 7.1–7.12): every category of the news in its own order, each a
 * card with its number of articles, a grip to move it (from two categories on) and Hernoemen and Weghalen, which open
 * on the card through the address; a name another category has comes back as the question whether the two go
 * together. Below the list the field of a new category. Without categories the screen says that is fine.
 */
final class CategoriesResponse
{
    /**
     * @param  list<Screen>  $screens
     * @param  array{done: 'added'|'renamed'|'merged'|'deleted', category: int|null, from: string, to: string, articles: int}|null  $done  what the editor did right before (CategoriesRedirect)
     * @param  array{category: int, name: string, into: int}|null  $merge  the category whose card asks to put it together with another
     * @param  int|null  $renaming  the category whose card shows its name to change
     * @param  int|null  $deleting  the category whose card asks where its articles go
     */
    public static function make(Editor $editor, array $screens, Categories $categories, ?array $done, ?array $merge, ?int $renaming, ?int $deleting): Response
    {
        $locale = Locale::launcher();
        $count = count($categories->all);
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::news.categories.'.$key, $replace, $locale);
        $choice = static fn (string $key, int $number, array $replace = []): string => trans_choice('made-cms-package::news.categories.'.$key, $number, $replace + ['count' => $number], $locale);

        $cards = [];

        foreach ($categories->all as $index => $category) {
            $open = match (true) {
                $merge !== null && $merge['category'] === $category->id => 'merge',
                $renaming === $category->id => 'rename',
                $deleting === $category->id => 'delete',
                default => null,
            };

            $cards[] = [
                'id' => $category->id,
                'name' => $category->name,
                'articles' => $choice('articles', $category->articles),
                'card' => NewsLinks::categoryCard($category->id),
                'errors' => CategoriesRedirect::errors($category->id),
                'grip' => $text('grip', ['name' => $category->name, 'n' => $index + 1, 'm' => $count]),
                'moveUrl' => NewsLinks::moveCategory($category->id),
                'renameLink' => NewsLinks::categories($category->id, ['rename' => $category->id]),
                'renameLabel' => $text('rename_label', ['name' => $category->name]),
                'deleteLink' => NewsLinks::categories($category->id, ['delete' => $category->id]),
                'deleteLabel' => $text('delete_label', ['name' => $category->name]),
                'open' => $open,
                'renameUrl' => NewsLinks::renameCategory($category->id),
                'renameField' => 'made-cms-categorienaam-'.$category->id,
                'renameNote' => $choice('rename_note', $category->articles),
                'cancelUrl' => NewsLinks::categories($category->id),
                'merge' => $open === 'merge' ? self::merge($category, $merge, $categories, $choice) : null,
                'delete' => $open === 'delete' ? self::delete($category, $categories, $text, $choice) : null,
                'notice' => $done !== null && $done['category'] === $category->id ? self::done($done, $category, $count, $text, $choice) : null,
            ];
        }

        return Shell::respond('made-cms-package-launcher::cms.news.categories', $editor, $screens, Screen::News, [
            'indexUrl' => NewsLinks::index(),
            'intro' => $text($count === 0 ? 'intro_empty' : 'intro'),
            'count' => $count === 0 ? '' : $choice('count', $count),
            'order' => $count > 1 ? $text('order') : null,
            'listNotice' => $done !== null && $done['category'] === null ? self::deleted($done, $text, $choice) : null,
            'categories' => $cards,
            'movable' => $count > 1,
            'moved' => $text('moved'),
            'config' => [
                'csrf_token' => (string) csrf_token(),
                'texts' => [
                    'failed' => $text('failed'),
                    'expired' => (string) __('made-cms-package::pages.tree.texts.expired', [], $locale),
                ],
            ],
            'storeUrl' => NewsLinks::storeCategory(),
            'newField' => NewsLinks::newCategoryField(),
            'newErrors' => CategoriesRedirect::newErrors(),
            'newPlaceholder' => $text($count === 0 ? 'new_placeholder_first' : 'new_placeholder'),
            'newHint' => $text($count === 0 ? 'new_hint_first' : 'new_hint'),
            'maxName' => CategoryName::MAX_LENGTH,
            'treeScript' => LauncherAssetController::url('pages.js'),
        ]);
    }

    /**
     * The category is at its new place; the script reads the screen again for the list.
     */
    public static function moved(): Response
    {
        $response = new Response('', Response::HTTP_NO_CONTENT);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * The question whether a category goes into the one that has the name the editor typed, with that name to send
     * again. A category of that name that went in the meantime is named as typed.
     *
     * @param  array{category: int, name: string, into: int}  $merge
     * @param  callable(string, int, array<string, string|int>=): string  $choice
     * @return array{question: string, note: string, name: string, cancelUrl: string}
     */
    private static function merge(CategorySummary $category, array $merge, Categories $categories, callable $choice): array
    {
        $into = $categories->find($merge['into']);
        $intoName = $into === null ? $merge['name'] : $into->name;

        return [
            'question' => $choice('merge_question', $into === null ? 0 : $into->articles, ['into' => $intoName, 'name' => $category->name]),
            'note' => $choice('merge_note', $category->articles, ['into' => $intoName, 'name' => $category->name]),
            'name' => $merge['name'],
            'cancelUrl' => NewsLinks::categories($category->id, ['rename' => $category->id]),
        ];
    }

    /**
     * Where the articles of a category go when it is taken away: the other categories in their order, then none. The
     * last category offers only none, chosen. A category without articles asks nothing to choose.
     *
     * @param  callable(string, array<string, string|int>=): string  $text
     * @param  callable(string, int, array<string, string|int>=): string  $choice
     * @return array{url: string, empty: bool, question: string, field: string, choose: bool, options: list<array{value: string, label: string, chosen: bool}>, notes: list<string>}
     */
    private static function delete(CategorySummary $category, Categories $categories, callable $text, callable $choice): array
    {
        $others = array_values(array_filter($categories->all, static fn (CategorySummary $other): bool => $other->id !== $category->id));
        $last = $others === [];
        $options = array_map(static fn (CategorySummary $other): array => ['value' => (string) $other->id, 'label' => $other->name, 'chosen' => false], $others);
        $options[] = ['value' => DeleteCategoryRequest::NONE, 'label' => $text('none'), 'chosen' => $last];
        $empty = $category->articles === 0;

        return [
            'url' => NewsLinks::deleteCategory($category->id),
            'empty' => $empty,
            'question' => $empty ? $text('delete_question_empty', ['name' => $category->name]) : $choice('delete_question', $category->articles, ['name' => $category->name]),
            'field' => 'made-cms-categorie-naar-'.$category->id,
            'choose' => ! $last,
            'options' => $options,
            'notes' => $empty ? [$text('delete_empty_note')] : array_values(array_filter([
                $text('delete_note', ['name' => $category->name]),
                $last ? $text('delete_last_note') : null,
            ])),
        ];
    }

    /**
     * What the editor did to a category right before, on its card: the counts as the list holds them now.
     *
     * @param  array{done: 'added'|'renamed'|'merged'|'deleted', category: int|null, from: string, to: string, articles: int}  $done
     * @param  callable(string, array<string, string|int>=): string  $text
     * @param  callable(string, int, array<string, string|int>=): string  $choice
     */
    private static function done(array $done, CategorySummary $category, int $count, callable $text, callable $choice): ?string
    {
        return match ($done['done']) {
            'added' => $text($count === 1 ? 'added_first' : 'added', ['name' => $category->name]),
            'renamed', 'merged' => $choice($done['done'], $category->articles, ['from' => $done['from'], 'to' => $category->name]),
            'deleted' => null,
        };
    }

    /**
     * A category taken away, above the list: where its articles went.
     *
     * @param  array{done: 'added'|'renamed'|'merged'|'deleted', category: int|null, from: string, to: string, articles: int}  $done
     * @param  callable(string, array<string, string|int>=): string  $text
     * @param  callable(string, int, array<string, string|int>=): string  $choice
     */
    private static function deleted(array $done, callable $text, callable $choice): ?string
    {
        if ($done['done'] !== 'deleted') {
            return null;
        }

        return match (true) {
            $done['articles'] === 0 => $text('deleted', ['name' => $done['from']]),
            $done['to'] === '' => $choice('deleted_none', $done['articles'], ['name' => $done['from']]),
            default => $choice('deleted_moved', $done['articles'], ['name' => $done['from'], 'to' => $done['to']]),
        };
    }
}
