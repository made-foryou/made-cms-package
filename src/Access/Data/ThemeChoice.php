<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;

/**
 * The theme an editor chooses for the CMS in the account menu.
 */
final readonly class ThemeChoice
{
    public function __construct(
        public Editor $editor,
        public Theme $theme,
    ) {}
}
