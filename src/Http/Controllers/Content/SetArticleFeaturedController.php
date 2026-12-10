<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\SetArticleFeatured;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Requests\Content\SetArticleFeaturedRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * The star of a row of the news screen, and Ongedaan maken of its notice: the article is featured at once, or no
 * longer, outside its draft.
 */
final class SetArticleFeaturedController
{
    public function __invoke(SetArticleFeaturedRequest $request, Page $page): RedirectResponse
    {
        $featuring = $request->toData();

        SetArticleFeatured::run($page, $featuring);

        return ArticleRedirect::featured($page, $featuring->featured, $request->listUrl(), $request->isUndo());
    }
}
