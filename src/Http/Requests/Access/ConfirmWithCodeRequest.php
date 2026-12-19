<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\CodeConfirmation;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * An editor confirms it is them with the code from the mail, which only works in the browser that asked for it.
 */
final class ConfirmWithCodeRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => $this->text('code_required'),
            'code.string' => $this->text('code_required'),
            'code.max' => $this->text('code_wrong'),
        ];
    }

    public function toData(): CodeConfirmation
    {
        return new CodeConfirmation(
            editor: Visitor::requireEditor($this),
            binding: EditorSession::of($this)->binding(),
            code: preg_replace('/\s+/', '', $this->string('code')->toString()) ?? '',
        );
    }

    /**
     * The window a confirmation leads on to, or null for none.
     */
    public function for(): ?string
    {
        return AccountDialog::after($this->input('voor'));
    }

    public function refuse(): never
    {
        $this->rejectWith('code', $this->text('code_wrong'));
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::confirm($this->for(), code: true, subject: AccountDialog::subject($this, $this->for()));
    }

    private function text(string $key): string
    {
        return (string) __('made-cms-package::account.page.confirm.errors.'.$key);
    }
}
