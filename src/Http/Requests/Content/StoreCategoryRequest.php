<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;

/**
 * A new category of the news, from the field at the bottom of the screen Categorieën. A refusal goes back to that
 * field, in an error bag of its own.
 */
final class StoreCategoryRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.*' => $this->error('category_required'),
        ];
    }

    public function name(): string
    {
        return $this->string('name')->toString();
    }

    /**
     * Refuses a name another category has, which the message names as that category is called.
     */
    public function rejectTakenName(string $name): never
    {
        $this->rejectWith('name', (string) __('made-cms-package::news.errors.category_taken', ['name' => $name]));
    }

    public function rejectLongName(): never
    {
        $this->rejectWith('name', (string) __('made-cms-package::news.errors.category_long', ['limit' => CategoryName::MAX_LENGTH]));
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = CategoriesRedirect::newErrors();
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.NewsLinks::newCategoryField();
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }
}
