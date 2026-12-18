<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\EmailChangeRequest;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;
use Made\CmsPackage\Support\Locale;

/**
 * An editor asks for a code on a new address, in the window of a new address (design 5.10). An address that has an
 * account gets the same answer: only no mail goes there.
 */
final class RequestEmailChangeRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => $this->text('required'),
            'email.*' => (string) __('made-cms-package::launcher.errors.email_invalid'),
        ];
    }

    public function toData(): EmailChangeRequest
    {
        return new EmailChangeRequest(
            editor: Visitor::requireEditor($this),
            email: $this->string('email')->toString(),
            binding: EditorSession::of($this)->binding(),
        );
    }

    public function refuse(EmailChangeRejected $rejection): never
    {
        $this->rejectWith('email', $rejection->failure === EmailChangeFailure::TooSoon && $rejection->until !== null
            ? $this->text('too_soon', ['moment' => Day::moment($rejection->until, Locale::launcher())])
            : $this->text('same'));
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::EMAIL);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::account.page.email.errors.'.$key, $replace);
    }
}
