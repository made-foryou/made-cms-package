<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The one rule for until when the address of an editor stays as it is: while the old address can still undo the last
 * change, a new change would leave it nothing to undo. Null when the address can change.
 */
final class CheckEmailLock
{
    use AsAction;

    public function handle(Editor $editor): ?CarbonImmutable
    {
        return EmailChange::query()->ofEditor($editor->id)->undoable()->latestFirst()->first()?->undo_expires_at;
    }
}
