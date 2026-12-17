<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\CheckLink;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Http\Requests\Content\CheckLinksRequest;
use Made\CmsPackage\Http\Responses\LinksRedirect;

final class CheckLinkController
{
    public function __invoke(CheckLinksRequest $request, Link $link): RedirectResponse
    {
        return LinksRedirect::checked(CheckLink::run($link), $request->search(), $request->shown());
    }
}
