<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * The code from the mail on the new address, typed in the browser of the binding.
 */
final readonly class EmailChangeConfirmation
{
    public function __construct(
        public Editor $editor,
        public string $code,
        public string $binding,
        public ?string $userAgent,
    ) {}
}
