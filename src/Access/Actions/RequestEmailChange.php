<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailCandidate;
use Made\CmsPackage\Access\Data\EmailChangeRequest;
use Made\CmsPackage\Access\Data\IssuedEmailChange;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use Made\CmsPackage\Access\Events\EmailChangeRequested;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * Asks for a code on a new address; the address itself only changes with that code (ConfirmEmailChange). An address
 * that is taken gets the same request and the same answer, but no mail, so nobody learns which addresses have an
 * account.
 */
final class RequestEmailChange
{
    use AsAction;

    public function handle(EmailChangeRequest $request): EmailChange
    {
        $email = mb_strtolower(trim($request->email));
        $code = IssueLoginCode::make()->newCode();

        $change = DB::transaction(function () use ($request, $email, $code): EmailChange {
            $editor = Editor::query()->whereKey($request->editor->id)->lockForUpdate()->firstOrFail();

            if ($email === mb_strtolower(trim($editor->email))) {
                throw EmailChangeRejected::for($editor->id, EmailChangeFailure::Same);
            }

            // Until the old address can no longer undo the last change, the address stays as it is.
            $last = EmailChange::query()->ofEditor($editor->id)->undoable()->latestFirst()->first();

            if ($last?->undo_expires_at !== null) {
                throw EmailChangeRejected::tooSoon($editor->id, $last->undo_expires_at);
            }

            // Only the newest request of this browser works, so an older code can never be used after a new one.
            EmailChange::query()->ofEditor($editor->id)->pending()->boundTo($request->binding)->update(['consumed_at' => now()]);

            return EmailChange::query()->create([
                'editor_id' => $editor->id,
                'email' => $email,
                'previous_email' => $editor->email,
                'code_hash' => IssueLoginCode::make()->codeHash($code),
                'session_hash' => hash('sha256', $request->binding),
                'expires_at' => now()->addMinutes(config()->integer('made-cms-package.login_code.ttl_minutes')),
            ]);
        });

        if (! CheckEmailTaken::run(new EmailCandidate($email))) {
            EmailChangeRequested::dispatch(new IssuedEmailChange($change, $code));
        }

        return $change;
    }
}
