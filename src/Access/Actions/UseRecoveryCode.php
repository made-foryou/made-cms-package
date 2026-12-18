<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\RecoveryCodeUse;
use Made\CmsPackage\Access\Events\RecoveryCodeUsed;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Uses up one recovery code of the editor: it works once, typed with or without spaces and capitals. The editor hears
 * by mail that a code was used and how many are left (RecoveryCodeUsed).
 */
final class UseRecoveryCode
{
    use AsAction;

    public function handle(RecoveryCodeUse $use): bool
    {
        $editor = $use->editor;
        $hash = hash('sha256', mb_strtolower(trim($use->code)));
        $hashes = $editor->two_factor_recovery_codes ?? [];
        $remaining = array_values(array_filter($hashes, fn (string $stored): bool => ! hash_equals($stored, $hash)));

        if (count($remaining) === count($hashes)) {
            return false;
        }

        // Only while the stored codes are still the ones read, so two requests can never use the same code.
        $used = Editor::query()
            ->whereKey($editor->id)
            ->withRecoveryCodes($hashes)
            ->update(['two_factor_recovery_codes' => json_encode($remaining)]) === 1;

        if ($used) {
            RecoveryCodeUsed::dispatch($editor, count($remaining), $use->userAgent);
        }

        return $used;
    }
}
