<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailCandidate;
use Made\CmsPackage\Access\Data\EmailChangeConfirmation;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use Made\CmsPackage\Access\Events\EditorEmailChanged;
use Made\CmsPackage\Access\Exceptions\EmailChangeRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\LoginCode;

/**
 * Changes the address with the code that was mailed to it, in the browser that asked for it. The old address gets a
 * link to undo the change (EditorEmailChanged); until that link expires it stays held for this editor.
 */
final class ConfirmEmailChange
{
    use AsAction;

    public function handle(EmailChangeConfirmation $confirmation): EmailChange
    {
        $editorId = $confirmation->editor->id;
        $maxAttempts = config()->integer('made-cms-package.login_code.max_attempts');

        $change = EmailChange::query()
            ->ofEditor($editorId)
            ->pending()
            ->boundTo($confirmation->binding)
            ->latestFirst()
            ->first();

        // Counting first and atomically, so parallel guesses can never get past the maximum.
        if ($change === null || EmailChange::query()->whereKey($change->id)->withAttemptsBelow($maxAttempts)->increment('attempts') === 0) {
            throw EmailChangeRejected::for($editorId, EmailChangeFailure::Code);
        }

        if (! hash_equals($change->code_hash, IssueLoginCode::make()->codeHash($confirmation->code))) {
            if ($change->attempts + 1 >= $maxAttempts) {
                $change->update(['consumed_at' => now()]);
            }

            throw EmailChangeRejected::for($editorId, EmailChangeFailure::Code);
        }

        $undoToken = Str::random(64);

        try {
            $editor = DB::transaction(fn (): Editor => $this->change($change, $undoToken));
        } catch (UniqueConstraintViolationException) {
            // The unique index is the last guard: somebody got the address between the check and the write.
            throw EmailChangeRejected::for($editorId, EmailChangeFailure::Taken);
        }

        $change->refresh();

        EditorEmailChanged::dispatch($editor, $change, $undoToken, $confirmation->userAgent);

        return $change;
    }

    private function change(EmailChange $change, string $undoToken): Editor
    {
        $editor = Editor::query()->whereKey($change->editor_id)->lockForUpdate()->firstOrFail();

        // Consuming atomically, so the same code can never change the address twice.
        if (EmailChange::query()->whereKey($change->id)->pending()->update(['consumed_at' => now()]) === 0) {
            throw EmailChangeRejected::for($editor->id, EmailChangeFailure::Code);
        }

        if (CheckEmailTaken::run(new EmailCandidate($change->email))) {
            throw EmailChangeRejected::for($editor->id, EmailChangeFailure::Taken);
        }

        $previous = mb_strtolower(trim($editor->email));

        $editor->update(['email' => $change->email]);

        EmailChange::query()->whereKey($change->id)->update([
            'previous_email' => $previous,
            'confirmed_at' => now(),
            'undo_hash' => hash('sha256', $undoToken),
            'undo_expires_at' => now()->addHours(config()->integer('made-cms-package.auth.email_undo_hours')),
        ]);

        // Another browser can no longer change the address, and a code mailed to the old one no longer logs in.
        EmailChange::query()->ofEditor($editor->id)->pending()->update(['consumed_at' => now()]);
        LoginCode::query()->forEmail($previous)->active()->update(['consumed_at' => now()]);

        return $editor;
    }
}
