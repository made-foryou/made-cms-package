<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Timebox;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\LoginResult;
use Made\CmsPackage\Access\Data\PasskeyLogin;
use Made\CmsPackage\Access\Enums\LoginMethod;
use Made\CmsPackage\Access\Enums\LoginStatus;
use Made\CmsPackage\Access\Exceptions\PasskeyLoginRejected;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Support\Passkeys;

/**
 * Logs in with a passkey of the typed address that answered the options of this browser. The device asked for a
 * finger, a face or a pin, so no code from the app follows. Every failure looks and takes the same.
 */
final class LogInWithPasskey
{
    use AsAction;

    private const int MINIMUM_MICROSECONDS = 400_000;

    public function __construct(
        private readonly Timebox $timebox,
    ) {}

    public function handle(PasskeyLogin $login): LoginResult
    {
        return $this->timebox->call(fn (): LoginResult => $this->attempt($login), self::MINIMUM_MICROSECONDS);
    }

    private function attempt(PasskeyLogin $login): LoginResult
    {
        $editor = Editor::query()->firstWithEmail($login->email);
        $credentialId = Passkeys::credentialId($login->answer);

        if ($editor === null || $credentialId === null) {
            throw PasskeyLoginRejected::for($login->email);
        }

        // Locked, so two logins with the same answer at once check the counter one after the other.
        $used = DB::transaction(function () use ($login, $editor, $credentialId): bool {
            $passkey = Passkey::query()->ofEditor($editor->id)->withCredentialId($credentialId)->lockForUpdate()->first();
            $record = $passkey === null ? null : Passkeys::verify($login->options, $login->answer, $passkey->record);

            if ($passkey === null || $record === null) {
                return false;
            }

            // Using a passkey changes nothing of the passkey itself, so it never moves updated_at.
            Passkey::query()->whereKey($passkey->id)->toBase()->update(['record' => $record, 'last_used_at' => now()]);

            return true;
        });

        if (! $used) {
            throw PasskeyLoginRejected::for($login->email);
        }

        LogInEditor::run($editor, LoginMethod::Passkey, true);

        return new LoginResult(LoginStatus::LoggedIn, $editor, LoginMethod::Passkey);
    }
}
