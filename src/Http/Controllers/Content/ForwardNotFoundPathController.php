<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\ForwardNotFoundPath;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Http\Requests\Content\ForwardNotFoundPathRequest;
use Made\CmsPackage\Http\Responses\RedirectsRedirect;

final class ForwardNotFoundPathController
{
    public function __invoke(ForwardNotFoundPathRequest $request, NotFoundPath $door): RedirectResponse
    {
        try {
            $forwarded = ForwardNotFoundPath::run($door, $request->toData(), $request->editorId());
        } catch (RedirectRefused $refusal) {
            // The panel of a dead door has no field "Van": a refusal of the address says itself where it belongs.
            $request->rejectWith('to', $refusal->reason());
        }

        return RedirectsRedirect::forwarded($door, $forwarded, $request->filter());
    }
}
