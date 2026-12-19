<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor added a passkey and can log in with it from now on.
 */
final class PasskeyAdded
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly string $name,
        public readonly ?string $userAgent,
    ) {}
}
