<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\ExtendRedirect;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Requests\Content\ChangeRedirectRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class ExtendRedirectController
{
    public function __invoke(ChangeRedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        return RedirectsRedirect::extended(ExtendRedirect::run($redirect), $request->filter());
    }
}
