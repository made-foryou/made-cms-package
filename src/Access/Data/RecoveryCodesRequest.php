<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor who confirmed it is them and wants new recovery codes, so the old ones stop working. The user
 * agent only tells the editor in the mail where it was.
 */
final readonly class RecoveryCodesRequest
{
    public function __construct(
        public Editor $editor,
        public ?string $userAgent,
    ) {}
}
