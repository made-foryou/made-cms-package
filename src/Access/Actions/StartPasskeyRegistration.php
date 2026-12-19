<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasskeyRegistrationStart;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Support\Passkeys;

/**
 * The options for the browser to make a passkey for an editor: never on a device that holds one of theirs already, and
 * not past the most passkeys an editor may have. The caller keeps them for the answer, in this browser only.
 */
final class StartPasskeyRegistration
{
    use AsAction;

    public const int MAX_PASSKEYS = 10;

    public function handle(PasskeyRegistrationStart $start): string
    {
        $editor = $start->editor;

        if (! Passkeys::supported()) {
            throw PasskeyRejected::for($editor->id, PasskeyFailure::Unsupported);
        }

        $ids = Passkey::query()->ofEditor($editor->id)->orderBy('id')->pluck('credential_id')->all();

        if (count($ids) >= self::MAX_PASSKEYS) {
            throw PasskeyRejected::for($editor->id, PasskeyFailure::TooMany);
        }

        return Passkeys::creationOptions(
            userHandle: $this->userHandle($editor),
            userName: $editor->email,
            displayName: $editor->name,
            excludedIds: array_values(array_filter($ids, is_string(...))),
        );
    }

    /**
     * The same for every passkey of an editor, so a device replaces its own passkey of the editor instead of keeping
     * two. Made with the app key, so it names neither the id nor the address.
     */
    public function userHandle(Editor $editor): string
    {
        return hash_hmac('sha256', 'passkey-user:'.$editor->id, config()->string('app.key'), true);
    }
}
