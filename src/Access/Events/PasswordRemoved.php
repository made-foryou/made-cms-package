<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor removed the password, and two factor with it when that was on (twoFactorOff); every other device was
 * logged out.
 */
final class PasswordRemoved
{
    use Dispatchable;

    public function __construct(
        public readonly Editor $editor,
        public readonly bool $twoFactorOff,
        public readonly ?string $userAgent,
    ) {}
}
