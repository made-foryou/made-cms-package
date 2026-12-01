<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\RestoreNotFoundPath;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Http\Requests\Content\NotFoundPathRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class RestoreNotFoundPathController
{
    public function __invoke(NotFoundPathRequest $request, NotFoundPath $door): RedirectResponse
    {
        return RedirectsRedirect::restored(RestoreNotFoundPath::run($door), $request->filter());
    }
}
