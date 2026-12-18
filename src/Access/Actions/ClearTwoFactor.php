<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Takes two factor off an editor read with a lock: the secret, the recovery codes, the moment it went on and the last
 * code used. The caller saves the row in its own transaction, together with what else it changes.
 */
final class ClearTwoFactor
{
    use AsAction;

    public function handle(Editor $editor): void
    {
        $editor->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_timestep' => null,
        ]);
    }
}
