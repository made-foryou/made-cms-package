<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor asking for a code on a new address, in the browser of the binding.
 */
final readonly class EmailChangeRequest
{
    public function __construct(
        public Editor $editor,
        public string $email,
        public string $binding,
    ) {}
}
