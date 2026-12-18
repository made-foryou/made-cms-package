<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Checks a code from the authenticator app. A code is accepted once: its time step is stored, and an
 * atomic update makes sure two requests with the same code can never both get in.
 */
final class VerifyTwoFactorCode
{
    use AsAction;

    public function handle(Editor $editor, string $code): bool
    {
        $secret = $editor->two_factor_secret;

        $timestep = $secret === null ? null : MatchTwoFactorCode::run($secret, $code, $editor->two_factor_last_used_timestep ?? 0);

        if ($timestep === null) {
            return false;
        }

        $accepted = Editor::query()
            ->whereKey($editor->id)
            ->lastUsedTimestepBefore($timestep)
            ->update(['two_factor_last_used_timestep' => $timestep]) === 1;

        if ($accepted) {
            $editor->two_factor_last_used_timestep = $timestep;
            $editor->syncOriginalAttribute('two_factor_last_used_timestep');
        }

        return $accepted;
    }
}
