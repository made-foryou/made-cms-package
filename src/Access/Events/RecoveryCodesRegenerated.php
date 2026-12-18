<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor made new recovery codes (count); the old ones stopped working.
 */
final class RecoveryCodesRegenerated
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly int $count,
        public readonly ?string $userAgent,
    ) {}
}
