<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\ReplaceLink;
use Made\CmsPackage\Content\Exceptions\LinkReplacementRefused;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Http\Requests\Content\ReplaceLinkRequest;
use Made\CmsPackage\Http\Responses\LinksRedirect;
use Made\CmsPackage\Support\Locale;

final class ReplaceLinkController
{
    public function __invoke(ReplaceLinkRequest $request, Link $link): RedirectResponse
    {
        try {
            $replaced = ReplaceLink::run($link, $request->toData());
        } catch (LinkReplacementRefused $refused) {
            $request->rejectWith('to', (string) __('made-cms-package::links.screen.replace.refused.'.$refused->reason->value, [], Locale::launcher()));
        }

        return LinksRedirect::replaced($replaced, $request->shown());
    }
}
