<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor who confirmed it is them and wants to add an authenticator app.
 */
final readonly class TwoFactorSetupRequest
{
    public function __construct(
        public Editor $editor,
    ) {}
}
