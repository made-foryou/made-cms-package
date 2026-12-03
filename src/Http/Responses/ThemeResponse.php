<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Http\Cookies\ThemeCookie;

/**
 * The answer to a chosen theme: nothing to show for account.js, which switched the theme already; back to the page for a
 * plain form. Both give this browser the theme, so the login before the next login looks the same.
 */
final class ThemeResponse
{
    public static function chosen(Request $request, Theme $theme): Response|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->back()->withCookie(ThemeCookie::make($theme));
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->setCookie(ThemeCookie::make($theme));

        return $response;
    }
}
