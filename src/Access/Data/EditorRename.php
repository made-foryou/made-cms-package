<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * An editor gives themselves another name on the page Je account.
 */
final readonly class EditorRename
{
    /** As long as the column holds. */
    public const int MAX_LENGTH = 255;

    public function __construct(
        public Editor $editor,
        public string $name,
    ) {}
}
