<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Foundation\Vite;
use Illuminate\Http\Response;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Actions\DescribeWhatsNew;
use Made\CmsPackage\Access\Data\WhatsNew;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Http\Launcher\Appearance;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * The frame around every page of the CMS: the header with the editor, the menu of their screens and the assets.
 * The pages differ per editor, so they are never cached, framed or indexed.
 *
 * @phpstan-import-type Card from ReleaseNoteCards
 */
final class Shell
{
    /** The flash with the notice after a change, shown on top of the next page. */
    public const string NOTICE = 'made-cms-package.notice';

    /**
     * @param  view-string  $view
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  array<string, mixed>  $data  what the page itself shows
     * @param  PageTree|null  $pages  the pages of the site for the menu, when the page has them already
     * @param  Page|null  $page  the page whose screen is open
     * @param  WhatsNew|null  $whatsNew  what is new for the editor, when the page has read it already
     * @param  bool  $offersWhatsNew  whether the page itself links to the panel of Wat is er nieuw (Start), so it is there
     *                                also without news
     */
    public static function respond(string $view, Editor $editor, array $screens, ?Screen $current, array $data, ?PageTree $pages = null, ?Page $page = null, ?WhatsNew $whatsNew = null, bool $offersWhatsNew = false): Response
    {
        $html = view($view, [
            ...self::data($editor, $screens, $current, $pages, $page, $whatsNew ?? DescribeWhatsNew::run($editor), $offersWhatsNew),
            ...$data,
        ])->render();

        return new Response($html, 200, [
            'Cache-Control' => 'no-store, private',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * Where an editor gets help from MADE, when the host configured it.
     */
    public static function helpUrl(): ?string
    {
        $url = config('made-cms-package.mail.help_url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * @param  list<Screen>  $screens
     * @return array<string, mixed>
     */
    private static function data(Editor $editor, array $screens, ?Screen $current, ?PageTree $pages, ?Page $page, WhatsNew $whatsNew, bool $offersWhatsNew): array
    {
        $locale = Locale::launcher();
        $pages ??= in_array(Screen::Pages, $screens, true) ? ListPages::run() : null;

        return [
            'locale' => $locale,
            't' => fn (string $key, array $replace = []): string => (string) __('made-cms-package::'.$key, $replace, $locale),
            'site' => Site::name(),
            'home' => request()->getBaseUrl().'/',
            'startUrl' => Endpoints::url('made-cms-package.start'),
            'editor' => Visitor::profile($editor),
            'logoutUrl' => Endpoints::url('made-cms-package.logout'),
            'themeUrl' => Endpoints::url('made-cms-package.account.theme'),
            // Je account, in the account menu; no item of the side menu is current on it.
            'account' => [
                'url' => Endpoints::url('made-cms-package.account'),
                'current' => request()->routeIs('made-cms-package.account'),
            ],
            'menu' => Menu::groups($screens, $current, $pages, $page),
            'notice' => self::notice(),
            // The form errors of the last request; also when the host's web group does not share them.
            'errors' => self::errors(),
            'current' => $current,
            // The name of the screen in its title and the trail: the news screen takes the label of the collection.
            'screenName' => $current === null ? null : ScreenName::of($current),
            'helpUrl' => self::helpUrl(),
            // Below the menu: the page of every version, with "Nieuw" while a version the editor did not see has news.
            'whatsNew' => [
                'url' => Endpoints::url('made-cms-package.whats-new'),
                'news' => $whatsNew->news !== null,
                'current' => request()->routeIs('made-cms-package.whats-new'),
                'panel' => self::whatsNewPanel($whatsNew, $screens, $locale, $offersWhatsNew),
            ],
            'stylesheet' => LauncherAssetController::url('cms.css'),
            'darkStylesheet' => LauncherAssetController::url('cms-dark.css'),
            'appearance' => Appearance::of(Visitor::themeOf($editor)),
            'script' => LauncherAssetController::url('cms.js'),
            'accountScript' => LauncherAssetController::url('account.js'),
            'fonts' => [
                'heading' => LauncherAssetController::url('nunito-700.woff2'),
                'text' => LauncherAssetController::url('instrument-sans.woff2'),
            ],
            'nonce' => class_exists(Vite::class) ? app(Vite::class)->cspNonce() : null,
        ];
    }

    /**
     * The panel of Wat is er nieuw beside the page: on a page that links to it and on every page while the header
     * announces news, never without a version; null elsewhere, so the page has no dialog and loads no script for it.
     *
     * @param  list<Screen>  $screens
     * @return array{cards: list<Card>, config: array{csrf_token: string, seen_url: string}, script: string}|null
     */
    private static function whatsNewPanel(WhatsNew $whatsNew, array $screens, string $locale, bool $offered): ?array
    {
        if ($whatsNew->version === null || (! $offered && $whatsNew->news === null)) {
            return null;
        }

        return [
            'cards' => ReleaseNoteCards::of($whatsNew, $screens, $locale),
            'config' => [
                'csrf_token' => (string) csrf_token(),
                'seen_url' => Endpoints::url('made-cms-package.whats-new.seen'),
            ],
            'script' => LauncherAssetController::url('whats-new.js'),
        ];
    }

    /**
     * The notice a change left in the session: its text and, after deleting a page, where to restore it.
     *
     * @return array{text: string, restoreUrl: string|null}|null
     */
    private static function notice(): ?array
    {
        $notice = request()->hasSession() ? request()->session()->get(self::NOTICE) : null;

        if (! is_array($notice) || ! is_string($notice['text'] ?? null) || ! is_string($notice['title'] ?? null)) {
            return null;
        }

        $restore = $notice['restore'] ?? null;
        // A notice about an article says it in the words of the news, where those say something else.
        $screen = Screen::tryFrom(is_string($notice['screen'] ?? null) ? $notice['screen'] : '') ?? Screen::Pages;
        $replace = array_filter(
            array_diff_key($notice, ['text' => true, 'restore' => true, 'screen' => true]),
            static fn (mixed $value, mixed $key): bool => is_string($key) && is_string($value),
            ARRAY_FILTER_USE_BOTH,
        );

        return [
            'text' => PageScreen::text($screen, 'notices.'.$notice['text'], $replace),
            'restoreUrl' => is_int($restore) ? PageLinks::restore($restore) : null,
        ];
    }

    private static function errors(): ViewErrorBag
    {
        $errors = request()->hasSession() ? request()->session()->get('errors') : null;

        return $errors instanceof ViewErrorBag ? $errors : new ViewErrorBag;
    }
}
