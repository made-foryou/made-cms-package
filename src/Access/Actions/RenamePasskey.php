<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasskeyRename;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Passkey;

/**
 * Gives a passkey of the editor a new name. Nothing about logging in changes, so nobody gets a mail.
 */
final class RenamePasskey
{
    use AsAction;

    public function handle(PasskeyRename $rename): Passkey
    {
        $passkey = Passkey::query()->ofEditor($rename->editorId)->whereKey($rename->passkeyId)->first();

        if ($passkey === null) {
            throw PasskeyRejected::for($rename->editorId, PasskeyFailure::Unknown);
        }

        $passkey->update(['name' => TidyPasskeyName::run($rename->name)]);

        return $passkey;
    }
}
