<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\RecoveryCodes;
use Made\CmsPackage\Access\Data\TwoFactorConfirmation;
use Made\CmsPackage\Access\Events\TwoFactorEnabled;
use Made\CmsPackage\Access\Exceptions\TwoFactorCodeRejected;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Turns two factor on once the app shows a valid code for the secret it scanned: the secret, fresh recovery codes for
 * a lost phone and the moment are stored together, never one without the others. The code is used up with it.
 */
final class ConfirmTwoFactor
{
    use AsAction;

    public function handle(TwoFactorConfirmation $confirmation): RecoveryCodes
    {
        $timestep = MatchTwoFactorCode::run($confirmation->secret, $confirmation->code);

        if ($timestep === null) {
            throw TwoFactorCodeRejected::for($confirmation->editor->id);
        }

        $codes = MakeRecoveryCodes::run();

        $editor = DB::transaction(function () use ($confirmation, $codes, $timestep): Editor {
            $editor = Editor::query()->whereKey($confirmation->editor->id)->lockForUpdate()->firstOrFail();

            if ($editor->password === null || $editor->password === '') {
                throw TwoFactorSetupNotAllowed::noPassword($editor->id);
            }

            if ($editor->two_factor_confirmed_at !== null) {
                throw TwoFactorSetupNotAllowed::alreadyEnabled($editor->id);
            }

            $editor->forceFill([
                'two_factor_secret' => $confirmation->secret,
                'two_factor_recovery_codes' => MakeRecoveryCodes::make()->hashes($codes),
                'two_factor_confirmed_at' => now()->toImmutable(),
                'two_factor_last_used_timestep' => $timestep,
            ])->save();

            return $editor;
        });

        TwoFactorEnabled::dispatch($editor, $confirmation->userAgent);

        return $codes;
    }
}
