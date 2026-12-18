<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Access\Actions\CheckPassword;
use Made\CmsPackage\Access\Data\NewPassword;
use Made\CmsPackage\Access\Exceptions\PasswordRejected;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * An editor sets or changes the password, after confirming it is them. The requirements are CheckPassword's; this only
 * asks for something to check.
 */
final class SetPasswordRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => $this->text('required'),
            'password.string' => $this->text('required'),
        ];
    }

    public function toData(): NewPassword
    {
        return new NewPassword(
            editor: Visitor::requireEditor($this),
            password: $this->string('password')->toString(),
            keepRemembered: EditorSession::of($this)->remembered(),
            userAgent: $this->userAgent(),
        );
    }

    /**
     * Back to the window, with the first requirement the password missed under the field, and every requirement it
     * missed marked in the list (requirement.<value>).
     */
    public function refuse(PasswordRejected $exception): never
    {
        $messages = ['password' => $this->text($exception->failed[0]->value, ['min' => CheckPassword::MINIMUM_LENGTH])];

        foreach ($exception->failed as $requirement) {
            $messages['requirement.'.$requirement->value] = $requirement->value;
        }

        throw ValidationException::withMessages($messages)
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::PASSWORD);
    }

    /**
     * @param  array<string, int>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::account.page.password.errors.'.$key, $replace);
    }
}
