<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A recovery code typed by an editor whose password was right, at a login or to confirm it is them. The user agent only
 * tells the editor in the mail where it was.
 */
final readonly class RecoveryCodeUse
{
    public function __construct(
        public Editor $editor,
        public string $code,
        public ?string $userAgent,
    ) {}
}
