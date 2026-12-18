<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailCandidate;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The one rule for whether an address is taken: an editor has it (as the database compares, so an address it treats
 * as the same counts too), or it is the old address of a change its link can still undo, which holds it for that
 * editor until the link expires.
 */
final class CheckEmailTaken
{
    use AsAction;

    public function handle(EmailCandidate $candidate): bool
    {
        return Editor::query()->forEmail($candidate->email)->exists()
            || EmailChange::query()->reserving($candidate->email)->exists();
    }
}
