<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * A page in the style of the panel that a link in a mail opens. Its url holds a secret, so it is never cached, framed
 * or passed on as a referrer.
 */
final class LauncherPage
{
    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public static function make(Request $request, string $view, array $data, int $status = 200): Response
    {
        $html = view($view, [
            'locale' => Locale::launcher(),
            'site' => Site::name(),
            'stylesheet' => LauncherAssetController::url('launcher.css'),
            'darkStylesheet' => LauncherAssetController::url('launcher-dark.css'),
            'appearance' => Appearance::of(Visitor::theme($request)),
            'script' => LauncherAssetController::url('launcher.js'),
            'fonts' => [
                'heading' => LauncherAssetController::url('nunito-700.woff2'),
                'text' => LauncherAssetController::url('instrument-sans.woff2'),
            ],
            'nonce' => class_exists(Vite::class) ? app(Vite::class)->cspNonce() : null,
            ...$data,
        ])->render();

        return new Response($html, $status, [
            'Cache-Control' => 'no-store, private',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
