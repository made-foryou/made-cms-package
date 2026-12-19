<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Actions\TidyPasskeyName;
use Made\CmsPackage\Access\Data\PasskeyRename;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor gives a passkey of their own a name, right after adding it or later: a name is needed.
 */
final class RenamePasskeyRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.TidyPasskeyName::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $text = fn (string $key): string => (string) __('made-cms-package::account.page.passkey.errors.'.$key, ['max' => TidyPasskeyName::MAX_LENGTH]);

        return [
            'name.required' => $text('name_required'),
            'name.string' => $text('name_required'),
            'name.max' => $text('name_long'),
        ];
    }

    public function toData(): PasskeyRename
    {
        return new PasskeyRename(
            editorId: $this->editorId(),
            passkeyId: $this->passkeyId(),
            name: $this->string('name')->toString(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::PASSKEY_NAME, ['passkey' => (string) $this->passkeyId()]);
    }

    private function passkeyId(): int
    {
        return (int) $this->route('passkey');
    }
}
