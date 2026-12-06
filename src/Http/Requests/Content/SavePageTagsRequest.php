<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PagesAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;

/**
 * The tags an editor chose in the window of a row on the pages screen: the ticked ones, and with "Maak" the typed name
 * as a tag next to them. With "Klaar" the field only searched the list, so its text is left out. The block of the row
 * and the search of the screen (under PagesAddress::CARRIED, apart from the tags of the page) go along, so a refusal
 * and the answer go back to that row.
 */
final class SavePageTagsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['integer'],
            'new_tag' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tags.array' => $this->error('tags_invalid'),
            'tags.*.integer' => $this->error('tags_invalid'),
            'new_tag.string' => $this->error('tag_required'),
        ];
    }

    public function toData(): PageTagChoice
    {
        $name = $this->input('new_tag');

        return new PageTagChoice(
            tagIds: $this->ticked('tags'),
            newName: $this->boolean('make') && is_string($name) && trim($name) !== '' ? $name : null,
        );
    }

    /**
     * The block the row stands in: a key of a menu, the pages in no menu (PagesResponse::NONE), or the main menu for the
     * list of what a search finds and for what it does not know.
     */
    public function block(): string
    {
        $block = $this->input('block');

        return is_string($block) && preg_match('/^[a-z][a-z0-9_-]*$/', $block) === 1 ? $block : Menus::MAIN;
    }

    /**
     * The search of the screen the row stood on, as its address, without what is no option.
     *
     * @return array<string, string|list<string>>
     */
    public function screenQuery(): array
    {
        $screen = $this->input(PagesAddress::CARRIED);

        return PagesAddress::query(PagesAddress::read(is_array($screen) ? $screen : []));
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = PageRedirect::tagErrors($this->block(), $this->pageId());
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.PageRedirect::row($this->block(), $this->pageId());
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::pages.errors.'.$key);
    }

    private function pageId(): int
    {
        $page = $this->route('page');

        return $page instanceof Page ? $page->id : (int) (is_numeric($page) ? $page : 0);
    }
}
