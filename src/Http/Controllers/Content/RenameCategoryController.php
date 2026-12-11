<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\RenameCategory;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Exceptions\CategoryNameTaken;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Http\Cms\CategoryScreen;
use Made\CmsPackage\Http\Requests\Content\RenameCategoryRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Another name for a category; a name another category has comes back as the question whether the two go together.
 */
final class RenameCategoryController
{
    public function __invoke(RenameCategoryRequest $request, Collections $collections, Category $category): RedirectResponse
    {
        $categoryId = CategoryScreen::category($collections, $category);

        try {
            $renamed = RenameCategory::run($categoryId, $request->name(), $request->mergeConfirmed());
        } catch (CategoryNotFound) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (CategoryNameTaken $taken) {
            return CategoriesRedirect::askMerge($categoryId, $request->name(), $taken->categoryId);
        } catch (InvalidCategoryName) {
            $request->reject('name', 'category_required');
        } catch (CategoryNameTooLong) {
            $request->rejectLongName();
        }

        return CategoriesRedirect::renamed($renamed);
    }
}
