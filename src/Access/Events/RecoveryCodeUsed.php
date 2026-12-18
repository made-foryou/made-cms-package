<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor got past two factor with a recovery code, which stopped working; left says how many still work.
 */
final class RecoveryCodeUsed
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly int $left,
        public readonly ?string $userAgent,
    ) {}
}
