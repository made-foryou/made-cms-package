<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\PasswordRemoval;
use Made\CmsPackage\Access\Events\PasswordRemoved;
use Made\CmsPackage\Access\Exceptions\PasswordNotSet;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Removes the password of a logged-in editor who confirmed it is them; a code by mail is the way in from then on.
 * Two factor goes off with it, since it asks for a code after the password, and so does a setup that was never
 * confirmed. Every other device is logged out as after a new password (sessions_valid_from, remember_token); this
 * device stays logged in, and remembered when it was. Says whether two factor was on.
 */
final class RemovePassword
{
    use AsAction;

    public function handle(PasswordRemoval $removal): bool
    {
        [$editor, $twoFactorOff] = DB::transaction(function () use ($removal): array {
            $editor = Editor::query()->whereKey($removal->editor->id)->lockForUpdate()->firstOrFail();

            if ($editor->password === null || $editor->password === '') {
                throw PasswordNotSet::for($editor->id);
            }

            $twoFactorOff = $editor->two_factor_confirmed_at !== null;

            $editor->forceFill([
                'password' => null,
                'password_changed_at' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_last_used_timestep' => null,
                'sessions_valid_from' => now()->toImmutable(),
            ]);
            $editor->setRememberToken(null);
            $editor->save();

            return [$editor, $twoFactorOff];
        });

        if ($removal->keepRemembered) {
            AuthenticateEditor::run($editor, true);
        }

        PasswordRemoved::dispatch($editor, $twoFactorOff, $removal->userAgent);

        return $twoFactorOff;
    }
}
