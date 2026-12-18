<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\CodeConfirmation;
use Made\CmsPackage\Access\Enums\ConfirmationFailure;
use Made\CmsPackage\Access\Exceptions\ConfirmationRejected;
use Made\CmsPackage\Access\Models\ConfirmationCode;

/**
 * Confirms that the logged-in editor is at the keyboard with the code from the mail: the newest active code of the
 * editor, asked for in this browser, within the allowed number of attempts.
 */
final class ConfirmWithCode
{
    use AsAction;

    public function handle(CodeConfirmation $confirmation): void
    {
        $editorId = $confirmation->editor->id;
        $maxAttempts = config()->integer('made-cms-package.login_code.max_attempts');

        $code = ConfirmationCode::query()
            ->ofEditor($editorId)
            ->active()
            ->boundTo($confirmation->binding)
            ->latestFirst()
            ->first();

        // Counting first and atomically, so parallel guesses can never get past the maximum.
        if ($code === null || ConfirmationCode::query()->whereKey($code->id)->withAttemptsBelow($maxAttempts)->increment('attempts') === 0) {
            throw ConfirmationRejected::for($editorId, ConfirmationFailure::Code);
        }

        if (! hash_equals($code->code_hash, IssueLoginCode::make()->codeHash($confirmation->code))) {
            if ($code->attempts + 1 >= $maxAttempts) {
                $code->update(['consumed_at' => now()]);
            }

            throw ConfirmationRejected::for($editorId, ConfirmationFailure::Code);
        }

        // Consuming atomically too, so the same code can never confirm twice.
        if (ConfirmationCode::query()->whereKey($code->id)->active()->update(['consumed_at' => now()]) === 0) {
            throw ConfirmationRejected::for($editorId, ConfirmationFailure::Code);
        }
    }
}
