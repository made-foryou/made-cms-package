<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Closure;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Page;

final class ChangeDraft
{
    use AsAction;

    /**
     * The one way to change the draft of a page: every Action that writes the draft, publishes it, throws it away or
     * plans its publication runs its change through here.
     *
     * In a transaction it reads the page again with its row locked, so changes at the same time follow each other
     * instead of overwriting each other, and a page loaded before (by the route) never brings an old draft back. The
     * page it gets takes the stored state, whatever it held unsaved. The change gets the working copy (the draft, else
     * the published strips) and the page, writes what changes on the page and returns what the Action gives back;
     * the page is saved before the commit. A draft that no longer changes anything (CompareDraft) falls away, so
     * draft_strips is null unless there is something to publish or discard, and draft_started_at holds when the draft
     * that is there began (null without one). A change that writes notes its editor in updated_by (NotePageEditor;
     * null when the change has none).
     *
     * After the change every link of both versions becomes a destination (ResolveLinks): what the side panel sends, a
     * version put back, or a link stored before there were destinations. That makes the published strips change form
     * outside a publication, the one write of them besides PutDraftLive, which changes nothing a visitor sees; on its
     * own it moves neither updated_at nor updated_by. When the strips of a version changed, the places of the files of
     * the media library and of the links follow in the same transaction (SyncMediaUsage, SyncLinkUsage). Events it
     * dispatches go out after the commit (ShouldDispatchAfterCommit), and an exception rolls everything back.
     *
     * It throws what the change throws (so no @throws of its own: the callers declare theirs), and a
     * ModelNotFoundException when the page was deleted after it was loaded.
     *
     * @template TResult
     *
     * @param  Closure(PageStrips, Page): TResult  $change
     * @param  int|null  $editorId  the editor who makes the change; null when that is not known
     * @return TResult
     */
    public function handle(Page $page, Closure $change, ?int $editorId = null): mixed
    {
        return DB::transaction(static function () use ($page, $change, $editorId): mixed {
            $stored = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
            $page->setRawAttributes($stored->getAttributes(), sync: true);

            $result = $change(PageStrips::fromArray($page->draft_strips ?? $page->strips), $page);
            $changed = $page->isDirty();

            ResolveLinks::run($page);

            if ($page->draft_strips !== null && CompareDraft::run($page)->count() === 0) {
                $page->draft_strips = null;
            }

            $page->draft_started_at = $page->draft_strips === null ? null : ($page->draft_started_at ?? now()->toImmutable());

            $stripsChanged = $page->isDirty(['strips', 'draft_strips']);

            if ($changed) {
                NotePageEditor::run($page, $editorId);
                $page->save();
            } else {
                Page::withoutTimestamps(static fn (): bool => $page->save());
            }

            if ($stripsChanged) {
                SyncMediaUsage::run($page);
                SyncLinkUsage::run($page);
            }

            return $result;
        });
    }
}
