<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor who confirmed it is them and turns two factor off. The user agent only tells the editor in the mail
 * where it was.
 */
final readonly class TwoFactorShutdown
{
    public function __construct(
        public Editor $editor,
        public ?string $userAgent,
    ) {}
}
