<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\ThemeChoice;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Events\EditorThemeChosen;
use Made\CmsPackage\Access\Models\Editor;

final class ChooseTheme
{
    use AsAction;

    /**
     * Stores the theme of the CMS for the account, so it holds on every device. A theme is a preference, no change of
     * the account, so updated_at stays; the theme the editor has already changes nothing.
     */
    public function handle(ThemeChoice $choice): void
    {
        $editor = $choice->editor;
        $previous = $editor->theme ?? Theme::System;

        if ($previous === $choice->theme) {
            return;
        }

        Editor::query()->whereKey($editor->id)->toBase()->update(['theme' => $choice->theme->value]);

        $editor->theme = $choice->theme;
        $editor->syncOriginalAttribute('theme');

        EditorThemeChosen::dispatch($editor, $choice->theme, $previous);
    }
}
