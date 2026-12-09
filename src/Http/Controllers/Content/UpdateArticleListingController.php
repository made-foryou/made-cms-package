<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\UpdateArticleListing;
use Made\CmsPackage\Content\Exceptions\ArticlePhotoRefused;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Requests\Content\UpdateArticleListingRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * Saves the card "In de lijst" of an article. A refusal goes back to the card with its field and the reason.
 */
final class UpdateArticleListingController
{
    public function __invoke(UpdateArticleListingRequest $request, Page $page): RedirectResponse
    {
        try {
            UpdateArticleListing::run($page, $request->toData());
        } catch (ArticleSummaryTooLong) {
            $request->reject('summary', 'summary_long');
        } catch (ArticlePhotoRefused $refused) {
            $request->reject('photo', 'photo_'.$refused->reason->value);
        }

        return ArticleRedirect::listingSaved($page);
    }
}
