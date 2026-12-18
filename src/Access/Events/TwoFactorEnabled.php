<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor turned two factor on and got new recovery codes.
 */
final class TwoFactorEnabled
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly ?string $userAgent,
    ) {}
}
