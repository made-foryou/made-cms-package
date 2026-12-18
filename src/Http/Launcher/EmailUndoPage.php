<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The page behind "Dit was ik niet" in the mail to the old address: what the button does, that the account is back,
 * or that the link expired or was used (the same answer for both, and for a token that never was a link).
 */
final class EmailUndoPage
{
    public static function confirm(Request $request, EmailChange $change, string $token): Response
    {
        return self::make($request, 'confirm', $change, [
            'action' => $request->getBaseUrl().route('made-cms-package.email.undo.confirm', ['token' => $token], false),
        ]);
    }

    public static function done(Request $request, EmailChange $change): Response
    {
        return self::make($request, 'done', $change);
    }

    public static function expired(Request $request): Response
    {
        return self::make($request, 'expired', null, status: 410);
    }

    /**
     * @param  'confirm'|'done'|'expired'  $state
     * @param  array<string, mixed>  $data
     */
    private static function make(Request $request, string $state, ?EmailChange $change, array $data = [], int $status = 200): Response
    {
        return LauncherPage::make($request, 'made-cms-package-launcher::email-undo', [
            'state' => $state,
            'old' => $change?->previous_email,
            'new' => $change?->email,
            'hours' => config()->integer('made-cms-package.auth.email_undo_hours'),
            'login' => $request->getBaseUrl().route('made-cms-package.login', [], false),
            'action' => null,
            ...$data,
        ], $status);
    }
}
