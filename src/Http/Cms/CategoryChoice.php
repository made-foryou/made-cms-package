<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\Categories;
use Made\CmsPackage\Content\Data\CategorySummary;

/**
 * The category of an article as an editor chooses it, in Nieuw bericht and in De basis: the categories in the order of
 * the editor, "Geen categorie" last (decision 13), as the value of one field. Content gets an id or null; whether that
 * category is still there is for Content to say.
 */
final class CategoryChoice
{
    /**
     * The field of the forms.
     */
    public const string FIELD = 'category';

    /**
     * The value for no category; a category is its id.
     */
    public const string NONE = 'none';

    /**
     * Nothing (a site without categories sends no field), none, or the id of a category.
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['nullable', 'string', 'regex:/^(none|[1-9][0-9]{0,9})$/'];
    }

    /**
     * The category id of a value of the field, null for none or nothing.
     */
    public static function id(string $value): ?int
    {
        return ctype_digit($value) ? (int) $value : null;
    }

    /**
     * The value of the field for a category id, none for null.
     */
    public static function value(?int $categoryId): string
    {
        return $categoryId === null ? self::NONE : (string) $categoryId;
    }

    /**
     * The choices, the categories in their order and none last; the one whose value is chosen is checked.
     *
     * @return list<array{value: string, label: string, chosen: bool}>
     */
    public static function options(Categories $categories, string $chosen, string $locale): array
    {
        $options = array_map(static fn (CategorySummary $category): array => [
            'value' => (string) $category->id,
            'label' => $category->name,
            'chosen' => (string) $category->id === $chosen,
        ], $categories->all);

        $options[] = [
            'value' => self::NONE,
            'label' => (string) __('made-cms-package::news.categories.none', [], $locale),
            'chosen' => $chosen === self::NONE,
        ];

        return $options;
    }

    /**
     * The category a new article starts with: the one used most (decision 11), the first while none is used; none
     * without a category.
     */
    public static function start(Categories $categories): string
    {
        return self::value($categories->mostUsedId);
    }

    /**
     * The category that starts chosen because the editor uses it most: only while it has articles.
     */
    public static function mostUsed(Categories $categories): ?CategorySummary
    {
        $category = $categories->mostUsedId === null ? null : $categories->find($categories->mostUsedId);

        return $category !== null && $category->articles > 0 ? $category : null;
    }
}
