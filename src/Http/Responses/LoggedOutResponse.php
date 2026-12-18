<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Access\Actions\ShowLauncher;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Http\Cookies\ThemeCookie;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Session\EditorSession;

/**
 * After logging out: a new csrf token and what the launcher shows now; without javascript back to the page. The editor
 * who logged out leaves this browser the theme of the account, so the login looks like the CMS they left.
 */
final class LoggedOutResponse
{
    public static function make(Request $request, ?Theme $theme = null): JsonResponse|RedirectResponse
    {
        $request->session()->regenerateToken();
        EditorSession::of($request)->forget();

        if (! $request->expectsJson()) {
            $response = redirect()->back();
        } else {
            $visitor = Visitor::of($request);
            $response = SessionResponse::make($request, $visitor, ShowLauncher::run($visitor));
        }

        if ($theme !== null) {
            $response->headers->setCookie(ThemeCookie::make($theme));
        }

        return $response;
    }
}
