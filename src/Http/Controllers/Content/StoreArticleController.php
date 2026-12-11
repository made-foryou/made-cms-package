<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\CreateArticle;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Exceptions\ArticlePhotoRefused;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidPageSlug;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Http\Cms\CategoryChoice;
use Made\CmsPackage\Http\Requests\Content\StoreArticleRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * Creates the article of the steps, a draft, and shows Klaar. A refusal goes back to the steps with its field, and a
 * taken address with the first free one filled in.
 */
final class StoreArticleController
{
    public function __invoke(StoreArticleRequest $request, Collections $collections): RedirectResponse
    {
        $collection = $collections->first();

        if ($collection === null) {
            return ArticleRedirect::news();
        }

        try {
            $article = CreateArticle::run($request->toData($collection->key()));
        } catch (InvalidPageSlug) {
            $request->reject('slug', 'slug_invalid');
        } catch (PageSlugTooLong) {
            $request->reject('slug', 'slug_long');
        } catch (PagePathTaken $taken) {
            $request->rejectTakenPath('slug', $taken, 'path_taken_free', 'path_taken');
        } catch (PagePathTooLong) {
            $request->reject('slug', 'path_long');
        } catch (ArticleSummaryTooLong) {
            $request->reject('summary', 'summary_long');
        } catch (ArticlePhotoRefused $refused) {
            $request->reject('photo', 'photo_'.$refused->reason->value);
        } catch (CategoryNotFound) {
            $request->reject(CategoryChoice::FIELD, 'category_gone');
        } catch (OverviewPageMissing) {
            return ArticleRedirect::news();
        }

        return ArticleRedirect::created($article);
    }
}
