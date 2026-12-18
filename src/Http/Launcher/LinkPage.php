<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Exceptions\LoginLinkRejected;

/**
 * The page behind the link in the login mail.
 */
final class LinkPage
{
    /**
     * Why the button did not log in: another browser than the one that asked for the code, or a used or expired link.
     */
    public static function rejected(Request $request, LoginLinkRejected $rejected, string $token): Response
    {
        return $rejected->otherBrowser
            ? self::make($request, 'other_browser', $token, 403)
            : self::make($request, 'expired', $token, 410);
    }

    /**
     * @param  'confirm'|'other_browser'|'expired'  $state
     */
    public static function make(Request $request, string $state, string $token, int $status = 200): Response
    {
        return LauncherPage::make($request, 'made-cms-package-launcher::link', [
            'state' => $state,
            'minutes' => config()->integer('made-cms-package.login_code.ttl_minutes'),
            'action' => $request->getBaseUrl().route('made-cms-package.login.link.confirm', ['token' => $token], false),
        ], $status);
    }
}
