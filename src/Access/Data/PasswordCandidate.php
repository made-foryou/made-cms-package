<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A password an editor wants to use, checked against the requirements before it is stored.
 */
final readonly class PasswordCandidate
{
    public function __construct(
        public Editor $editor,
        public string $password,
    ) {}
}
