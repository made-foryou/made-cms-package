<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EditorSessionCheck;

/**
 * The one rule for whether a session still counts after a new or removed password (sessions_valid_from): one that
 * started before it is logged out. A remembered login after it counts, as every remember cookie from before stopped
 * working; a session that does not know its start counts only while the password never changed, so an update of the
 * package logs nobody out.
 */
final class CheckEditorSession
{
    use AsAction;

    public function handle(EditorSessionCheck $check): bool
    {
        $validFrom = $check->editor->sessions_valid_from;

        if ($validFrom === null || $check->viaRemember) {
            return true;
        }

        return $check->startedAt !== null && $check->startedAt >= $validFrom->getTimestamp();
    }
}
