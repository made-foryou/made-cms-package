<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor set a password (replaced is false) or changed it; every other device was logged out.
 */
final class PasswordChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly bool $replaced,
        public readonly ?string $userAgent,
    ) {}
}
