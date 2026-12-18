<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\EditorRename;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor gives themselves another name on Je account: a name is needed, at most as long as the column holds.
 */
final class RenameEditorRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.EditorRename::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => $this->text('required'),
            'name.string' => $this->text('required'),
            'name.max' => $this->text('long', ['max' => EditorRename::MAX_LENGTH]),
        ];
    }

    public function toData(): EditorRename
    {
        return new EditorRename(
            editor: Visitor::requireEditor($this),
            name: $this->string('name')->toString(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::url();
    }

    /**
     * @param  array<string, int>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::account.page.name.errors.'.$key, $replace);
    }
}
