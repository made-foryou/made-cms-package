<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * @extends Builder<EmailChange>
 */
final class EmailChangeBuilder extends Builder
{
    /**
     * Requests whose code still works: not used, not replaced and not expired.
     */
    public function pending(): self
    {
        return $this
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Changes the old address can still undo: confirmed, not undone yet and the link not expired.
     */
    public function undoable(): self
    {
        return $this
            ->whereNotNull('confirmed_at')
            ->whereNull('undone_at')
            ->where('undo_expires_at', '>', now());
    }

    public function ofEditor(int $editorId): self
    {
        return $this->where('editor_id', $editorId);
    }

    public function boundTo(string $binding): self
    {
        return $this->where('session_hash', hash('sha256', $binding));
    }

    public function forUndoLink(string $token): self
    {
        return $this->where('undo_hash', hash('sha256', $token));
    }

    /**
     * Changes whose old address is held for its link, typed in any case: until the link expires nobody else gets it.
     */
    public function reserving(string $email): self
    {
        return $this->undoable()->where('previous_email', mb_strtolower(trim($email)));
    }

    public function withAttemptsBelow(int $max): self
    {
        return $this->where('attempts', '<', $max);
    }

    public function latestFirst(): self
    {
        return $this->orderByDesc('id');
    }
}
