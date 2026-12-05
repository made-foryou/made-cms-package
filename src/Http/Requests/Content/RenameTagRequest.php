<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Models\Tag;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\TagsRedirect;

/**
 * The new name an editor typed for a tag on the screen Tags, and whether they confirmed putting it together with the
 * tag that has that name. How long a name may be and which names are one are rules of TagName; a refusal goes back to
 * the card of the tag, in an error bag of its own.
 */
final class RenameTagRequest extends LauncherRequest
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
            'name.*' => $this->error('tag_required'),
            'merge.*' => $this->error('tag_required'),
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

    protected function prepareForValidation(): void
    {
        $this->errorBag = TagsRedirect::errors($this->tagId());
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.PageLinks::tagCard($this->tagId());
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::pages.errors.'.$key);
    }

    private function tagId(): int
    {
        $tag = $this->route('tag');

        return $tag instanceof Tag ? $tag->id : (int) (is_numeric($tag) ? $tag : 0);
    }
}
