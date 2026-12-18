<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\RecoveryCodes;
use Made\CmsPackage\Access\Data\RecoveryCodesRequest;
use Made\CmsPackage\Access\Events\RecoveryCodesRegenerated;
use Made\CmsPackage\Access\Exceptions\TwoFactorNotEnabled;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Gives an editor with two factor new recovery codes, shown once; the old ones stop working. The app goes on working.
 */
final class RegenerateRecoveryCodes
{
    use AsAction;

    public function handle(RecoveryCodesRequest $request): RecoveryCodes
    {
        $codes = MakeRecoveryCodes::run();

        $editor = DB::transaction(function () use ($request, $codes): Editor {
            $editor = Editor::query()->whereKey($request->editor->id)->lockForUpdate()->firstOrFail();

            if ($editor->two_factor_confirmed_at === null) {
                throw TwoFactorNotEnabled::for($editor->id);
            }

            $editor->forceFill(['two_factor_recovery_codes' => MakeRecoveryCodes::make()->hashes($codes)])->save();

            return $editor;
        });

        RecoveryCodesRegenerated::dispatch($editor, count($codes->codes), $request->userAgent);

        return $codes;
    }
}
