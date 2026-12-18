<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\RecoveryCodesRequest;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor makes new recovery codes in the window of two factor, which makes the old ones stop working.
 */
final class RegenerateRecoveryCodesRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): RecoveryCodesRequest
    {
        return new RecoveryCodesRequest(
            editor: Visitor::requireEditor($this),
            userAgent: $this->userAgent(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return AccountRedirect::window(AccountDialog::TWO_FACTOR);
    }
}
