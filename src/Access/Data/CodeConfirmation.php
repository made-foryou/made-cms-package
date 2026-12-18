<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor confirming it is them with the code from the mail, in the browser that asked for it.
 */
final readonly class CodeConfirmation
{
    public function __construct(
        public Editor $editor,
        public string $binding,
        public string $code,
    ) {}
}
