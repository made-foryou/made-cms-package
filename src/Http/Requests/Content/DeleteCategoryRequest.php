<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\CategoryDestination;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;

/**
 * Taking a category away from its card on the screen Categorieën, with where its articles go: `none`, or the id of
 * another category. Nothing chosen is fine for a category without articles; for one with articles the Action refuses
 * it, back at the list of the card.
 */
final class DeleteCategoryRequest extends LauncherRequest
{
    /**
     * The value of the list for no category.
     */
    public const string NONE = 'none';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'to' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to.*' => $this->error('category_choose'),
        ];
    }

    /**
     * Where the articles go: none, another category, or null when the editor chose nothing.
     */
    public function destination(): ?CategoryDestination
    {
        $to = $this->string('to')->toString();

        return match (true) {
            $to === self::NONE => CategoryDestination::none(),
            ctype_digit($to) => CategoryDestination::category((int) $to),
            default => null,
        };
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = CategoriesRedirect::errors($this->categoryId());
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.NewsLinks::categoryCard($this->categoryId());
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }

    private function categoryId(): int
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category->id : (int) (is_numeric($category) ? $category : 0);
    }
}
