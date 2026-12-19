<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasskeyRemoval;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Events\PasskeyRemoved;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Passkey;

/**
 * Removes a passkey of the editor, so it no longer logs in. Nobody is logged out: the mail says what to do when it was
 * not the editor.
 */
final class RemovePasskey
{
    use AsAction;

    /**
     * @return string the name of the passkey that was removed
     */
    public function handle(PasskeyRemoval $removal): string
    {
        $editorId = $removal->editor->id;

        [$name, $left] = DB::transaction(function () use ($removal, $editorId): array {
            $passkey = Passkey::query()->ofEditor($editorId)->whereKey($removal->passkeyId)->lockForUpdate()->first();

            if ($passkey === null) {
                throw PasskeyRejected::for($editorId, PasskeyFailure::Unknown);
            }

            $passkey->delete();

            return [$passkey->name, Passkey::query()->ofEditor($editorId)->count()];
        });

        PasskeyRemoved::dispatch($removal->editor, $name, $left, $removal->userAgent);

        return $name;
    }
}
