<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasskeyRegistration;
use Made\CmsPackage\Access\Enums\PasskeyFailure;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Exceptions\PasskeyRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Support\Passkeys;

/**
 * Stores the passkey the browser made for the options of this editor, and mails the editor about it.
 */
final class AddPasskey
{
    use AsAction;

    public function handle(PasskeyRegistration $registration): Passkey
    {
        $editorId = $registration->editor->id;
        $registered = Passkeys::register($registration->options, $registration->answer);

        if ($registered === null || ! hash_equals(StartPasskeyRegistration::make()->userHandle($registration->editor), $registered['userHandle'])) {
            throw PasskeyRejected::for($editorId, PasskeyFailure::Invalid);
        }

        try {
            [$editor, $passkey] = DB::transaction(function () use ($registration, $registered, $editorId): array {
                // Locking the editor makes two passkeys added at once count each other.
                $editor = Editor::query()->whereKey($editorId)->lockForUpdate()->firstOrFail();

                if (Passkey::query()->withCredentialId($registered['id'])->exists()) {
                    throw PasskeyRejected::for($editorId, PasskeyFailure::Exists);
                }

                if (Passkey::query()->ofEditor($editorId)->count() >= StartPasskeyRegistration::MAX_PASSKEYS) {
                    throw PasskeyRejected::for($editorId, PasskeyFailure::TooMany);
                }

                $passkey = Passkey::query()->create([
                    'editor_id' => $editorId,
                    'credential_id' => $registered['id'],
                    'credential_hash' => hash('sha256', $registered['id']),
                    'record' => $registered['record'],
                    'name' => TidyPasskeyName::run($registration->name),
                ]);

                return [$editor, $passkey];
            });
        } catch (UniqueConstraintViolationException) {
            throw PasskeyRejected::for($editorId, PasskeyFailure::Exists);
        }

        PasskeyAdded::dispatch($editor, $passkey->name, $registration->userAgent);

        return $passkey;
    }
}
