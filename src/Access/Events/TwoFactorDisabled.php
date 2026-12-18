<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor turned two factor off; the recovery codes stopped working with it.
 */
final class TwoFactorDisabled
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly ?string $userAgent,
    ) {}
}
