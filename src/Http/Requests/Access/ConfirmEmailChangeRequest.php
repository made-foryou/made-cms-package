<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Access\Data\EmailChangeConfirmation;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * An editor changes the address with the code from the mail on the new address (design 5.11), which only works in the
 * browser that asked for it.
 */
final class ConfirmEmailChangeRequest extends LauncherRequest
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

    public function toData(): EmailChangeConfirmation
    {
        return new EmailChangeConfirmation(
            editor: Visitor::requireEditor($this),
            code: preg_replace('/\s+/', '', $this->string('code')->toString()) ?? '',
            binding: EditorSession::of($this)->binding(),
            userAgent: $this->userAgent(),
        );
    }

    /**
     * A wrong code goes back to its field; an address that got an account meanwhile back to the field of the address.
     */
    public function refuse(EmailChangeRejected $rejection): never
    {
        if ($rejection->failure === EmailChangeFailure::Taken) {
            throw ValidationException::withMessages(['email' => $this->text('taken')])
                ->errorBag($this->errorBag)
                ->redirectTo(AccountRedirect::window(AccountDialog::EMAIL));
        }

        $this->rejectWith('code', $this->text('code_wrong'));
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::EMAIL_CODE);
    }

    private function text(string $key): string
    {
        return (string) __('made-cms-package::account.page.email.errors.'.$key);
    }
}
