<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\PasswordConfirmation;
use Made\CmsPackage\Access\Enums\ConfirmationFailure;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor confirms it is them with the password, and with the code from the app (or a recovery code) when two factor
 * is on, before the window it is for (voor). Six digits are the code from the app, anything else a recovery code.
 */
final class ConfirmWithPasswordRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
            'code' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => $this->text('password_required'),
            'password.string' => $this->text('password_required'),
            'code.string' => $this->text('two_factor_wrong'),
            'code.max' => $this->text('two_factor_wrong'),
        ];
    }

    public function toData(): PasswordConfirmation
    {
        $code = preg_replace('/\s+/', '', $this->string('code')->toString()) ?? '';
        $fromApp = preg_match('/^\d{6}$/', $code) === 1;

        return new PasswordConfirmation(
            editor: Visitor::requireEditor($this),
            password: $this->string('password')->toString(),
            twoFactorCode: $fromApp ? $code : null,
            recoveryCode: ! $fromApp && $code !== '' ? $this->string('code')->trim()->toString() : null,
            userAgent: $this->userAgent(),
        );
    }

    /**
     * The window a confirmation leads on to, or null for none.
     */
    public function for(): ?string
    {
        return AccountDialog::after($this->input('voor'));
    }

    public function refuse(ConfirmationRejected $exception): never
    {
        if ($exception->failure === ConfirmationFailure::TwoFactor) {
            $this->rejectWith('code', $this->text($this->filled('code') ? 'two_factor_wrong' : 'two_factor_required'));
        }

        $this->rejectWith('password', $this->text('password_wrong'));
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::confirm($this->for(), subject: AccountDialog::subject($this, $this->for()));
    }

    private function text(string $key): string
    {
        return (string) __('made-cms-package::account.page.confirm.errors.'.$key);
    }
}
