<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\ConfirmationCodeRequest;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * An editor asks for a code by mail to confirm it is them, tied to this browser, before the window it is for (voor).
 */
final class SendConfirmationCodeRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): ConfirmationCodeRequest
    {
        return new ConfirmationCodeRequest(
            editor: Visitor::requireEditor($this),
            binding: EditorSession::of($this)->binding(),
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

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::confirm($this->for(), subject: AccountDialog::subject($this, $this->for()));
    }
}
