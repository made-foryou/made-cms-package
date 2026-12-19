<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor removed a passkey; it no longer logs in. $left counts the passkeys the editor has after it.
 */
final class PasskeyRemoved
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly string $name,
        public readonly int $left,
        public readonly ?string $userAgent,
    ) {}
}
