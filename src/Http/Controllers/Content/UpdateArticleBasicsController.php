<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\UpdateArticleBasics;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidPageSlug;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\CategoryChoice;
use Made\CmsPackage\Http\Requests\Content\UpdateArticleBasicsRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * Saves the card "De basis" of an article. A refusal goes back to the card with its field, and a taken address with
 * the first free one filled in.
 */
final class UpdateArticleBasicsController
{
    public function __invoke(UpdateArticleBasicsRequest $request, Page $page): RedirectResponse
    {
        try {
            $updated = UpdateArticleBasics::run($page, $request->toData());
        } catch (InvalidPageSlug) {
            $request->reject('slug', 'slug_invalid');
        } catch (PageSlugTooLong) {
            $request->reject('slug', 'slug_long');
        } catch (PagePathTaken $taken) {
            $request->rejectTakenPath('slug', $taken, 'path_taken_proposed', 'path_taken');
        } catch (PagePathTooLong) {
            $request->reject('slug', 'path_long');
        } catch (CategoryNotFound) {
            $request->reject(CategoryChoice::FIELD, 'category_gone');
        }

        return ArticleRedirect::basicsSaved($updated);
    }
}
