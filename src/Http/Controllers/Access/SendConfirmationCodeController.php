<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Access\Actions\IssueConfirmationCode;
use Made\CmsPackage\Http\Requests\Access\SendConfirmationCodeRequest;
use Made\CmsPackage\Http\Responses\AccountRedirect;

/**
 * An editor asks for a code by mail in the window Bevestigen of Je account.
 */
final class SendConfirmationCodeController
{
    public function __invoke(SendConfirmationCodeRequest $request): RedirectResponse
    {
        IssueConfirmationCode::run($request->toData());

        return AccountRedirect::codeSent($request, $request->for());
    }
}
