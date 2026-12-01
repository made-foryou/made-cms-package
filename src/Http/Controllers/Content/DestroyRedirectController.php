<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\DeleteRedirect;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Requests\Content\ChangeRedirectRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class DestroyRedirectController
{
    public function __invoke(ChangeRedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        $from = (string) $redirect->loadMissing('route')->route?->path;

        DeleteRedirect::run($redirect);

        return RedirectsRedirect::deleted($from, $request->filter());
    }
}
