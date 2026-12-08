<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PageScreen;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards a route of the edit shell of a page by the screen of that page (PageScreen): Pagina's for a page of the tree,
 * Nieuws for an article. A guest goes to the login page, an editor who does not open that screen gets a 403.
 */
final class EnsurePageScreenAccess
{
    public function __construct(
        private readonly EnsureScreenAccess $screens,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->route('page');

        if (! $page instanceof Page) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return $this->screens->handle($request, $next, PageScreen::of($page)->value);
    }
}
