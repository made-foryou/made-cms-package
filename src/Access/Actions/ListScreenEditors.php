<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Builders\EditorBuilder;
use Made\CmsPackage\Access\Data\ScreenEditor;
use Made\CmsPackage\Access\Data\ScreenVisit;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;

final class ListScreenEditors
{
    use AsAction;

    /**
     * The editors who open a screen (Role::screens()), by name and then by id, for a choice on that screen such as the
     * writer of an article. The editor of $keep stays in the list when they no longer open it, so a choice made before
     * still shows; an editor who is gone is not there.
     *
     * @return list<ScreenEditor>
     */
    public function handle(Screen $screen, ?int $keep = null): array
    {
        $roles = array_values(array_filter(Role::cases(), static fn (Role $role): bool => in_array($screen, $role->screens(), true)));

        $editors = Editor::query()
            ->where(static function (EditorBuilder $query) use ($roles, $keep): void {
                $query->withAnyRole($roles);

                if ($keep !== null) {
                    // Not orWhereKey(): Laravel 12, which the package still supports, does not have it.
                    $query->orWhere($query->getModel()->getQualifiedKeyName(), $keep);
                }
            })
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'roles'])
            ->all();

        return array_values(array_map(static fn (Editor $editor): ScreenEditor => new ScreenEditor(
            id: $editor->id,
            name: $editor->name,
            opensScreen: CheckScreenAccess::run(new ScreenVisit(editor: $editor, screen: $screen)),
        ), $editors));
    }
}
