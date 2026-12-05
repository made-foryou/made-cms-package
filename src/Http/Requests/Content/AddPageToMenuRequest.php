<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;

/**
 * The page an editor puts in another menu, from "Pagina toevoegen" in the block of that menu. A refusal goes back to
 * that block, in an error bag of its own, so only that block shows it.
 */
final class AddPageToMenuRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page_id.*' => $this->error('menu_page_required'),
        ];
    }

    public function pageId(): int
    {
        return $this->integer('page_id');
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = PageRedirect::menuErrors($this->menu());
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.PageRedirect::menuBlock($this->menu());
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::pages.errors.'.$key);
    }

    private function menu(): string
    {
        $menu = $this->route('menu');

        return is_string($menu) ? $menu : '';
    }
}
