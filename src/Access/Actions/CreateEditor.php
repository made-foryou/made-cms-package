<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailCandidate;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Events\EditorCreated;
use Made\CmsPackage\Access\Exceptions\EditorAlreadyExists;
use Made\CmsPackage\Access\Exceptions\RolesRejected;
use Made\CmsPackage\Access\Models\Editor;

final class CreateEditor
{
    use AsAction;

    public function handle(NewEditor $new): Editor
    {
        $email = mb_strtolower(trim($new->email));
        $roles = Role::ordered($new->roles);

        if ($roles === []) {
            throw RolesRejected::empty();
        }

        if (CheckEmailTaken::run(new EmailCandidate($email))) {
            throw EditorAlreadyExists::for($email);
        }

        $editor = Editor::query()->create([
            'email' => $email,
            'name' => trim($new->name),
            'password' => $new->password,
            'password_changed_at' => $new->password === null ? null : now(),
            'roles' => $roles,
            // Nothing was updated for someone who just starts: the version that runs counts as seen.
            'whats_new_seen' => FindRunningVersion::run(),
            'theme' => Theme::System,
        ]);

        EditorCreated::dispatch($editor);

        return $editor;
    }
}
