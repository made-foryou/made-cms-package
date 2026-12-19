<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailChangeUndo;
use Made\CmsPackage\Access\Events\EditorEmailChangeUndone;
use Made\CmsPackage\Access\Exceptions\EmailUndoExpired;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\LoginCode;
use Made\CmsPackage\Access\Models\Passkey;

/**
 * "Dit was ik niet": the old address takes the account back, once and within the hours of the link. Whoever changed
 * the address may know the password and may have set up two factor or a passkey, so all of them go, every device is
 * logged out and every open code ends; the editor logs in with a code on the old address again. It logs nobody in.
 */
final class UndoEmailChange
{
    use AsAction;

    public function handle(EmailChangeUndo $undo): EmailChange
    {
        $change = EmailChange::query()->forUndoLink($undo->token)->undoable()->first();

        if ($change === null) {
            throw EmailUndoExpired::link();
        }

        $editor = DB::transaction(function () use ($change): Editor {
            $editor = Editor::query()->whereKey($change->editor_id)->lockForUpdate()->firstOrFail();

            // Marking it undone atomically, so the link works once, also for two clicks at the same time.
            if (EmailChange::query()->whereKey($change->id)->undoable()->update(['undone_at' => now()]) === 0) {
                throw EmailUndoExpired::link();
            }

            $editor->forceFill([
                'email' => $change->previous_email,
                'password' => null,
                'password_changed_at' => null,
                'sessions_valid_from' => now()->toImmutable(),
            ]);
            ClearTwoFactor::run($editor);
            $editor->setRememberToken(null);
            $editor->save();

            ConfirmationCode::query()->ofEditor($editor->id)->active()->update(['consumed_at' => now()]);
            EmailChange::query()->ofEditor($editor->id)->pending()->update(['consumed_at' => now()]);
            LoginCode::query()->forEmail($change->email)->active()->update(['consumed_at' => now()]);
            // Whoever changed the address may have added a passkey of their own; the editor adds theirs again.
            Passkey::query()->ofEditor($editor->id)->delete();

            return $editor;
        });

        $change->refresh();

        EditorEmailChangeUndone::dispatch($editor, $change, $undo->userAgent);

        return $change;
    }
}
