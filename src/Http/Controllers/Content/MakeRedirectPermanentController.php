<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\MakeRedirectPermanent;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Requests\Content\ChangeRedirectRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class MakeRedirectPermanentController
{
    public function __invoke(ChangeRedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        try {
            $redirect = MakeRedirectPermanent::run($redirect);
        } catch (RedirectRefused $refusal) {
            $request->rejectWith($refusal->field(), $refusal->reason());
        }

        return RedirectsRedirect::madePermanent($redirect, $request->filter());
    }
}
