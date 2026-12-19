<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor who confirmed it is them and wants to add a passkey.
 */
final readonly class PasskeyRegistrationStart
{
    public function __construct(
        public Editor $editor,
    ) {}
}
