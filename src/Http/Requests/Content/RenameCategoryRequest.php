<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;

/**
 * Another name for a category, from its card on the screen Categorieën; with merge=1 once the editor confirmed putting
 * it together with the category that has the name. A refusal goes back to the card, in its own error bag.
 */
final class RenameCategoryRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'merge' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.*' => $this->error('category_required'),
            'merge.*' => $this->error('category_required'),
        ];
    }

    public function name(): string
    {
        return $this->string('name')->toString();
    }

    public function mergeConfirmed(): bool
    {
        return $this->boolean('merge');
    }

    public function rejectLongName(): never
    {
        $this->rejectWith('name', (string) __('made-cms-package::news.errors.category_long', ['limit' => CategoryName::MAX_LENGTH]));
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
