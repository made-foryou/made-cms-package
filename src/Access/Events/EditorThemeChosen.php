<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;

final class EditorThemeChosen
{
    use Dispatchable;

    /**
     * @param  Theme  $previous  the theme before the choice; the editor holds the new one
     */
    public function __construct(
        public readonly Editor $editor,
        public readonly Theme $theme,
        public readonly Theme $previous,
    ) {}
}
