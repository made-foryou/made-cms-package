<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\UpdateRedirect;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Requests\Content\UpdateRedirectRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class UpdateRedirectController
{
    public function __invoke(UpdateRedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        try {
            $redirect = UpdateRedirect::run($redirect, $request->toData());
        } catch (RedirectRefused $refusal) {
            $request->rejectWith($refusal->field(), $refusal->reason());
        }

        return RedirectsRedirect::saved($redirect, $request->filter());
    }
}
