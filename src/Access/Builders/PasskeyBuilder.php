<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Access\Models\Passkey;

/**
 * @extends Builder<Passkey>
 */
final class PasskeyBuilder extends Builder
{
    public function ofEditor(int $editorId): self
    {
        return $this->where('editor_id', $editorId);
    }

    /**
     * The passkey with this base64url id, found by its hash: an id may be longer than an index holds.
     */
    public function withCredentialId(string $credentialId): self
    {
        return $this->where('credential_hash', hash('sha256', $credentialId));
    }

    public function newestFirst(): self
    {
        return $this->orderByDesc('created_at')->orderByDesc('id');
    }
}
