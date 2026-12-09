<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\TakeArticleOffline;
use Made\CmsPackage\Content\Exceptions\ArticleNotLive;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PublicationChange;
use Made\CmsPackage\Http\Requests\Content\ArticlePublicationRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * "Van de site halen" in the card "Publiceren" of an article, after its confirmation: the article is a draft again.
 */
final class TakeArticleOfflineController
{
    public function __invoke(ArticlePublicationRequest $request, Page $page): RedirectResponse
    {
        try {
            TakeArticleOffline::run($page, $request->editorId());
        } catch (ArticleNotLive) {
            $request->reject('publish', 'not_live');
        }

        return ArticleRedirect::publication($page, PublicationChange::Offline);
    }
}
