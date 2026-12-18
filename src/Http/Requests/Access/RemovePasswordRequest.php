<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\PasswordRemoval;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * An editor removes the password in its window of Je account, to log in with a code by mail from then on.
 */
final class RemovePasswordRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): PasswordRemoval
    {
        return new PasswordRemoval(
            editor: Visitor::requireEditor($this),
            keepRemembered: EditorSession::of($this)->remembered(),
            userAgent: $this->userAgent(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::REMOVE_PASSWORD);
    }
}
