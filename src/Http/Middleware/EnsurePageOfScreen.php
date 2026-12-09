<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PageScreen;
use Symfony\Component\HttpFoundation\Response;

/**
 * The routes of a screen know its own pages only (PageScreen::of()): those of the pages the pages of the tree, those of
 * the news the articles of the collection. Any other page answers 404 there, as a page that is not there would.
 */
final class EnsurePageOfScreen
{
    /**
     * The middleware for the routes of a page of one screen: ->middleware(EnsurePageOfScreen::using(Screen::News)).
     */
    public static function using(Screen $screen): string
    {
        return self::class.':'.$screen->value;
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $screen): Response
    {
        $page = $request->route('page');

        abort_if($page instanceof Page && PageScreen::of($page) !== Screen::from($screen), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
