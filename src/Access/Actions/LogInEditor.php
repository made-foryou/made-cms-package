<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Enums\LoginMethod;
use Made\CmsPackage\Access\Events\EditorLoggedIn;
use Made\CmsPackage\Access\Models\Editor;

/**
 * Logs an editor in to the CMS guard. The guard renews the session id, so a session fixed before the login is worthless.
 */
final class LogInEditor
{
    use AsAction;

    public function handle(Editor $editor, LoginMethod $method, bool $remember): void
    {
        AuthenticateEditor::run($editor, $remember);

        EditorLoggedIn::dispatch($editor, $method);
    }
}
