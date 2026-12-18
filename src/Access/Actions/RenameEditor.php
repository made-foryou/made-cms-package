<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EditorRename;

final class RenameEditor
{
    use AsAction;

    /**
     * Stores the name an editor gives themselves, its spaces squished, the name the CMS shows in versions and wherever it
     * names an editor. It is a change of the account, so updated_at moves; the name the editor has already, or none at
     * all, changes nothing.
     */
    public function handle(EditorRename $rename): void
    {
        $name = Str::squish($rename->name);

        if ($name === '' || $name === $rename->editor->name) {
            return;
        }

        $rename->editor->update(['name' => $name]);
    }
}
