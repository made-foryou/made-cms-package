<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Access\Data\TwoFactorConfirmation;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * An editor turns two factor on in its window of Je account, with a code from the app for the key this browser showed.
 */
final class ConfirmTwoFactorRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.*' => $this->text('code_incomplete'),
        ];
    }

    /**
     * The key is the one this browser showed the editor; without it (another browser, or the session started anew) the
     * window shows a new one to scan.
     *
     * @throws ValidationException
     */
    public function toData(): TwoFactorConfirmation
    {
        $editor = Visitor::requireEditor($this);
        $setup = EditorSession::of($this)->pendingTwoFactorSetup($editor->id) ?? $this->rejectWith('code', $this->text('expired'));

        return new TwoFactorConfirmation(
            editor: $editor,
            secret: $setup->secret,
            code: $this->string('code')->toString(),
            userAgent: $this->userAgent(),
        );
    }

    /**
     * @throws ValidationException
     */
    public function refuseCode(): never
    {
        $this->rejectWith('code', $this->text('code_invalid'));
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::TWO_FACTOR);
    }

    private function text(string $key): string
    {
        return (string) __('made-cms-package::account.page.two_factor.errors.'.$key);
    }
}
