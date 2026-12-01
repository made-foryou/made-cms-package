<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\CreateRedirect;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Http\Requests\Content\StoreRedirectRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class StoreRedirectController
{
    public function __invoke(StoreRedirectRequest $request): RedirectResponse
    {
        try {
            $redirect = CreateRedirect::run($request->toData());
        } catch (RedirectRefused $refusal) {
            $request->rejectWith($refusal->field(), $refusal->reason());
        }

        return RedirectsRedirect::created($redirect, $request->filter());
    }
}
