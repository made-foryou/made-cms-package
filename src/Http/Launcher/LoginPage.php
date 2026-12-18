<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Enums\LoginPageStep;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ListRecentWork;
use Made\CmsPackage\Content\Data\RecentWork;
use Made\CmsPackage\Content\Data\RecentWorkQuery;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * The login page: the steps of the panel without the site around it, ending at "verder waar je was".
 * It differs per browser, so it is never cached or framed.
 */
final class LoginPage
{
    /** How many pages and articles "verder waar je was" offers at most (design 3.6). */
    private const int RECENT = 3;

    public static function make(Request $request, LoginPageStep $step, ?Editor $editor): Response
    {
        $home = $request->getBaseUrl().'/';
        $locale = Locale::launcher();

        $html = view('made-cms-package-launcher::login', [
            'locale' => $locale,
            'mode' => 'page',
            'start' => $step->value,
            'editor' => Visitor::profile($editor),
            'endpoints' => Endpoints::all(),
            'site' => Site::name(),
            'home' => $home,
            'recent' => $editor === null ? [] : self::recent($editor, $locale),
            // The page of a guest holds no titles: once they are in, it loads again for the editor it then knows.
            'continue' => $editor === null ? $request->getBaseUrl().route('made-cms-package.login', [], false) : null,
            'helpUrl' => config('made-cms-package.mail.help_url'),
            'stylesheet' => LauncherAssetController::url('launcher.css'),
            'darkStylesheet' => LauncherAssetController::url('launcher-dark.css'),
            'appearance' => Appearance::of(Visitor::theme($request)),
            'script' => LauncherAssetController::url('launcher.js'),
            'fonts' => [
                'heading' => LauncherAssetController::url('nunito-700.woff2'),
                'text' => LauncherAssetController::url('instrument-sans.woff2'),
            ],
            'nonce' => class_exists(Vite::class) ? app(Vite::class)->cspNonce() : null,
        ])->render();

        return new Response($html, 200, [
            'Cache-Control' => 'no-store, private',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * What the editor changed last, of the kinds of work they open: each item leads to the edit shell, where they
     * worked on it, also for a draft without an address on the site.
     *
     * @return list<array{title: string, kind: 'page'|'article', when: string, status: string, url: string}>
     */
    private static function recent(Editor $editor, string $locale): array
    {
        $screens = ListScreens::run($editor);

        $work = ListRecentWork::run(new RecentWorkQuery(
            editorId: $editor->id,
            pages: in_array(Screen::Pages, $screens, true),
            articles: in_array(Screen::News, $screens, true),
            limit: self::RECENT,
        ));

        return array_map(fn (RecentWork $item): array => [
            'title' => Emphasis::plain($item->title),
            'kind' => $item->collection === null ? 'page' : 'article',
            'when' => Day::shortMoment($item->updatedAt, $locale),
            'status' => $item->collection === null
                ? PageState::of($item->status, $item->hidden)->value
                : ArticleState::of($item->status, $item->publishAt)->value,
            'url' => PageLinks::edit($item->id),
        ], $work);
    }
}
