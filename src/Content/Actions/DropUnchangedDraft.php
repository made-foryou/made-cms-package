<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Page;

final class DropUnchangedDraft
{
    use AsAction;

    /**
     * Lets a draft that no longer changes anything (CompareDraft) fall away, so draft_strips is null unless there is
     * something to publish or discard, and keeps draft_started_at with it: when the draft that is there began, null
     * without one. It only changes the attributes of the model; the caller saves.
     */
    public function handle(Page $page): void
    {
        if ($page->draft_strips !== null && CompareDraft::run($page)->count() === 0) {
            $page->draft_strips = null;
        }

        $page->draft_started_at = $page->draft_strips === null ? null : ($page->draft_started_at ?? now()->toImmutable());
    }
}
