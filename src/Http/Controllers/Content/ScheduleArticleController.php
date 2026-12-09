<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\SchedulePublication;
use Made\CmsPackage\Content\Exceptions\PublicationMomentPassed;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PublicationChange;
use Made\CmsPackage\Http\Requests\Content\ScheduleArticleRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * "Inplannen" and "Moment wijzigen" in the card "Publiceren" of an article: plans its publication at a moment.
 */
final class ScheduleArticleController
{
    public function __invoke(ScheduleArticleRequest $request, Page $page): RedirectResponse
    {
        try {
            SchedulePublication::run($page, $request->moment(), $request->editorId());
        } catch (PublicationMomentPassed) {
            $request->reject('publish_at', 'publish_at_passed');
        }

        return ArticleRedirect::publication($page, PublicationChange::Scheduled);
    }
}
