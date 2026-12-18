<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\TwoFactorShutdown;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor turns two factor off in its window of Je account, also without the app: confirming can be done by mail.
 */
final class TurnOffTwoFactorRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): TwoFactorShutdown
    {
        return new TwoFactorShutdown(
            editor: Visitor::requireEditor($this),
            userAgent: $this->userAgent(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::TWO_FACTOR);
    }
}
