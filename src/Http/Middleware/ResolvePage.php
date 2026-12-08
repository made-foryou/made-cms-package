<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RouteMatch;
use Illuminate\Routing\UrlGenerator;
use Made\CmsPackage\Access\Actions\CheckScreenAccess;
use Made\CmsPackage\Access\Data\ScreenVisit;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\FindPage;
use Made\CmsPackage\Content\Actions\FindPublishedPage;
use Made\CmsPackage\Content\Actions\FindRedirect;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\ServedAddress;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Http\Cms\PageScreen;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Routing\AddressHits;
use Made\CmsPackage\Http\Routing\RedirectLocation;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns the path of a page route into the published page at that address, or answers 404.
 *
 * The route action receives the page in place of the path, so `fn (Page $page)` gets it whatever its parameter is called.
 *
 * A GET or HEAD for another form of the address of a page ("/Over-Ons", "/over-ons/", "//over-ons") gets a 301 to the
 * canonical address, through this route so the prefix of its group stays, with the query string. An address without
 * a page sends a GET or HEAD on when a redirect works there (FindRedirect, RedirectLocation), else it is a 404, and so
 * is an address with a control character or that is no UTF-8, without a lookup.
 *
 * With `?made-cms=edit` an editor who opens the screen of the page (PageScreen: the pages for a page of the tree, the
 * news for an article) gets the edit mode, for the frame of the CMS: the page whatever its status, its working copy
 * through RenderStrips, and a response that is never stored, may be framed by the same origin and is not indexed.
 * `?made-cms=preview` gives the same outside the frame, for "Voorvertoning" in a tab of its own. For anyone else the
 * parameter changes nothing: a draft stays a 404.
 *
 * It counts the address (AddressHits): a 404 as a dead door, a redirect as used, a page for a crawler; never the
 * redirect to the canonical address, an address that can be none, or an editor in the edit mode or the preview.
 */
final class ResolvePage
{
    /**
     * The route parameter that holds the address. Not "page": implicit binding would then look the page up by id.
     */
    public const string PARAMETER = 'path';

    /**
     * The query parameter and the values the CMS loads a page with: in its frame, or as the preview in a tab of its own.
     */
    public const string QUERY = 'made-cms';

    public const string EDIT = 'edit';

    public const string PREVIEW = 'preview';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $path = $route instanceof RouteMatch ? $route->parameter(self::PARAMETER, '') : null;

        if (! $route instanceof RouteMatch || ! is_string($path)) {
            abort(404);
        }

        try {
            $path = PagePath::fromString($path);
        } catch (InvalidPagePath) {
            abort(404);
        }

        $editing = $this->asksEditMode($request);
        $page = $editing ? FindPage::run($path) : FindPublishedPage::run($path);

        // Whether the editor edits this page is decided by its screen: else the answer is that of a visitor.
        if ($editing && $page !== null && ! $this->opens($request, PageScreen::of($page))) {
            $editing = false;
            $page = FindPublishedPage::run($path);
        }

        if ($editing) {
            app()->instance(EditMode::class, EditMode::on());
        }

        if ($page === null) {
            $redirect = $this->redirect($request, $route, $path, $editing);

            if ($redirect !== null) {
                return $redirect;
            }

            AddressHits::count($request, HitOutcome::NotFound, $path, $editing);

            abort(404);
        }

        $canonical = $this->canonicalPath($route, $path);

        if ($request->isMethodCacheable() && rawurldecode($request->getPathInfo()) !== rawurldecode($canonical)) {
            $query = $request->getQueryString();

            return redirect()->to($query === null ? $canonical : $canonical.'?'.$query, 301);
        }

        AddressHits::count($request, HitOutcome::Page, $path, $editing);

        $route->setParameter(self::PARAMETER, $page);
        app()->instance(ServedAddress::class, ServedAddress::of($page->id, $canonical));

        $response = $next($request);

        if ($editing) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->setEtag(null);
        }

        return $response;
    }

    /**
     * Not in handle(): the launcher middleware around this one reads the edit mode after it returns.
     */
    public function terminate(Request $request, Response $response): void
    {
        app()->instance(EditMode::class, EditMode::off());
        app()->instance(ServedAddress::class, ServedAddress::none());
    }

    /**
     * The address of the page through this route, relative to the root: "/over-ons", or "/nl/over-ons" in a group with a prefix.
     * It is percent-encoded like the path info it is compared with.
     */
    private function canonicalPath(RouteMatch $route, PagePath $path): string
    {
        return app(UrlGenerator::class)->toRoute(
            $route,
            [...$route->parameters(), self::PARAMETER => ltrim($path->value, '/')],
            false,
        );
    }

    /**
     * The answer of a redirect at the address, for a GET or a HEAD: to its page through this route, so the prefix of
     * its group stays, or to its address as typed. Never stored for long, so a redirect that changed or went works at
     * once; never at all in the edit mode. Null when no redirect works there or it would send the visitor back here.
     */
    private function redirect(Request $request, RouteMatch $route, PagePath $path, bool $editing): ?RedirectResponse
    {
        $answer = $request->isMethodCacheable() ? FindRedirect::run($path) : null;

        if ($answer === null) {
            return null;
        }

        $destination = $answer->page === null ? (string) $answer->url : $this->canonicalPath($route, $answer->page);
        $location = RedirectLocation::of($request, $destination, $answer->onSite);

        if ($location === null) {
            return null;
        }

        AddressHits::redirected($request, $path, $answer->redirectId, $editing);

        return redirect()->to($location, $answer->status)->header('Cache-Control', $editing ? 'no-store, private' : 'no-cache, private');
    }

    /**
     * Whether an editor asks for the edit mode and may edit some page: one who opens a screen of the pages.
     */
    private function asksEditMode(Request $request): bool
    {
        if (! in_array($request->query(self::QUERY), [self::EDIT, self::PREVIEW], true)) {
            return false;
        }

        foreach (PageScreen::SCREENS as $screen) {
            if ($this->opens($request, $screen)) {
                return true;
            }
        }

        return false;
    }

    private function opens(Request $request, Screen $screen): bool
    {
        return CheckScreenAccess::run(new ScreenVisit(editor: Visitor::editor($request), screen: $screen));
    }
}
