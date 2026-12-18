<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\ConfirmationCodeRequest;
use Made\CmsPackage\Access\Data\IssuedConfirmationCode;
use Made\CmsPackage\Access\Events\ConfirmationCodeIssued;
use Made\CmsPackage\Access\Models\ConfirmationCode;

/**
 * Mails a logged-in editor a code that confirms it is them, as long and as short-lived as a login code. It is stored
 * apart from the login codes, so it can never log anybody in.
 */
final class IssueConfirmationCode
{
    use AsAction;

    public function handle(ConfirmationCodeRequest $request): IssuedConfirmationCode
    {
        $length = config()->integer('made-cms-package.login_code.length');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        // Only the newest code of this browser works, so an older mail can never be used after a new request.
        ConfirmationCode::query()->ofEditor($request->editor->id)->active()->boundTo($request->binding)->update(['consumed_at' => now()]);

        $confirmationCode = ConfirmationCode::query()->create([
            'editor_id' => $request->editor->id,
            'code_hash' => IssueLoginCode::make()->codeHash($code),
            'session_hash' => hash('sha256', $request->binding),
            'expires_at' => now()->addMinutes(config()->integer('made-cms-package.login_code.ttl_minutes')),
        ]);

        $issued = new IssuedConfirmationCode($confirmationCode, $code, $request->userAgent);

        ConfirmationCodeIssued::dispatch($issued);

        return $issued;
    }
}
