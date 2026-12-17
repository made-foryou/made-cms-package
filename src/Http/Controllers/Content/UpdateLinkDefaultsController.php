<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\UpdateLinkDefaults;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Http\Requests\Content\UpdateLinkDefaultsRequest;
use Made\CmsPackage\Http\Responses\LinksRedirect;

final class UpdateLinkDefaultsController
{
    public function __invoke(UpdateLinkDefaultsRequest $request, Link $link): RedirectResponse
    {
        return LinksRedirect::saved(UpdateLinkDefaults::run($link, $request->toData()), $request->search(), $request->shown());
    }
}
