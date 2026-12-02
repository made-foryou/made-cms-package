<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Models\Editor;

final class MarkWhatsNewSeen
{
    use AsAction;

    /**
     * Notes that the editor saw the notes of the version that runs (reading or closing Wat is er nieuw), never a lower
     * version than the one noted. Seeing is no change of the account, so updated_at stays.
     */
    public function handle(Editor $editor): void
    {
        $version = FindRunningVersion::run();

        if ($version === null || ($editor->whats_new_seen !== null && version_compare($editor->whats_new_seen, $version, '>='))) {
            return;
        }

        Editor::query()->whereKey($editor->id)->toBase()->update(['whats_new_seen' => $version]);

        $editor->whats_new_seen = $version;
        $editor->syncOriginalAttribute('whats_new_seen');
    }
}
