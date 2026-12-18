<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailUndoLink;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The change a link can still undo, to say on its page which address it puts back; null when the link expired, was
 * used or never was one. Opening the link changes nothing: only UndoEmailChange does.
 */
final class FindEmailUndo
{
    use AsAction;

    public function handle(EmailUndoLink $link): ?EmailChange
    {
        return EmailChange::query()->forUndoLink($link->token)->undoable()->first();
    }
}
