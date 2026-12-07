<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Models\Page;
use Symfony\Component\HttpFoundation\Response;

/**
 * The pages screen knows the pages of the tree only: for an article of a collection its routes answer 404, as they
 * would for a page that is not there.
 */
final class EnsureTreePage
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->route('page');

        abort_if($page instanceof Page && $page->collection !== null, Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
