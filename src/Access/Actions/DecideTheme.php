<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\LauncherVisitor;
use Made\CmsPackage\Access\Enums\Theme;

final class DecideTheme
{
    use AsAction;

    /**
     * The one rule for the theme of the CMS: a logged-in editor gets the theme of the account, else the theme this
     * browser remembers (the cookie of the last login or choice), else the computer or phone decides.
     */
    public function handle(LauncherVisitor $visitor): Theme
    {
        if ($visitor->editor !== null) {
            return $visitor->editor->theme ?? Theme::System;
        }

        return $visitor->browserTheme ?? Theme::System;
    }
}
