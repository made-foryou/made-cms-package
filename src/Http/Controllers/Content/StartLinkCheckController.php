<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Http\Requests\Content\CheckLinksRequest;
use Made\CmsPackage\Http\Responses\LinksRedirect;

final class StartLinkCheckController
{
    public function __invoke(CheckLinksRequest $request): RedirectResponse
    {
        return LinksRedirect::round(StartLinkCheck::run(), $request->search(), $request->shown());
    }
}
