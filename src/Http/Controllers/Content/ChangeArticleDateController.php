<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\ChangeArticleDate;
use Made\CmsPackage\Content\Exceptions\ArticleDateInFuture;
use Made\CmsPackage\Content\Exceptions\ArticleNotDated;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PublicationChange;
use Made\CmsPackage\Http\Requests\Content\ChangeArticleDateRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * "Wijzigen" at the date of an article in its card "Publiceren": the day it is dated, today or before.
 */
final class ChangeArticleDateController
{
    public function __invoke(ChangeArticleDateRequest $request, Page $page): RedirectResponse
    {
        try {
            ChangeArticleDate::run($page, $request->toData());
        } catch (ArticleNotDated) {
            $request->reject('dated_on', 'date_none');
        } catch (ArticleDateInFuture) {
            $request->reject('dated_on', 'date_future');
        }

        return ArticleRedirect::publication($page, PublicationChange::Dated);
    }
}
