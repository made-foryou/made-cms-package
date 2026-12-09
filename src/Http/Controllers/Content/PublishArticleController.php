<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Exceptions\PageAlreadyPublished;
use Made\CmsPackage\Content\Exceptions\PublicationRefused;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PublicationChange;
use Made\CmsPackage\Http\Requests\Content\ArticlePublicationRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * "Publiceren" and "Nu publiceren" in the card "Publiceren" of an article: puts its working copy live at once, which
 * takes a plan along. A strip that stops it is named in the edit shell, where its field is.
 */
final class PublishArticleController
{
    public function __invoke(ArticlePublicationRequest $request, Page $page): RedirectResponse
    {
        try {
            PublishPage::run($page, $request->editorId());
        } catch (PageAlreadyPublished) {
            $request->reject('publish', 'nothing_to_publish');
        } catch (PublicationRefused) {
            $request->reject('publish', 'publish_refused');
        }

        return ArticleRedirect::publication($page, PublicationChange::Published);
    }
}
