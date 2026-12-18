<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Made\CmsPackage\Access\Actions\CheckEditorSession;
use Made\CmsPackage\Access\Actions\LogOutEditor;
use Made\CmsPackage\Access\Data\EditorSessionCheck;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Session\EditorSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs the editor out of a session that no longer counts since the password changed (CheckEditorSession), on this
 * device only: the user of the site and the other devices stay as they are. A session that counts and does not know
 * its start (a remembered login, or one from before the update) notes it now.
 */
final class EndOutdatedSession
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = auth()->guard(config()->string('made-cms-package.auth.guard'));
        $editor = $request->hasSession() ? $guard->user() : null;

        if (! $editor instanceof Editor) {
            return $next($request);
        }

        $session = EditorSession::of($request);
        $viaRemember = $guard instanceof SessionGuard && $guard->viaRemember();

        if (! CheckEditorSession::run(new EditorSessionCheck($editor, $session->startedAt(), $viaRemember))) {
            LogOutEditor::run($editor, onlyThisDevice: true);
            $session->forget();

            return $next($request);
        }

        if ($session->startedAt() === null) {
            $session->start();
        }

        return $next($request);
    }
}
