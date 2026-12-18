<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\TwoFactorShutdown;
use Made\CmsPackage\Access\Events\TwoFactorDisabled;
use Made\CmsPackage\Access\Exceptions\TwoFactorNotEnabled;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Turns two factor off for a logged-in editor who confirmed it is them, also with only a code by mail when the phone
 * is gone. The password stays, and so do the other devices.
 */
final class TurnOffTwoFactor
{
    use AsAction;

    public function handle(TwoFactorShutdown $shutdown): void
    {
        $editor = DB::transaction(function () use ($shutdown): Editor {
            $editor = Editor::query()->whereKey($shutdown->editor->id)->lockForUpdate()->firstOrFail();

            if ($editor->two_factor_confirmed_at === null) {
                throw TwoFactorNotEnabled::for($editor->id);
            }

            ClearTwoFactor::run($editor);
            $editor->save();

            return $editor;
        });

        TwoFactorDisabled::dispatch($editor, $shutdown->userAgent);
    }
}
