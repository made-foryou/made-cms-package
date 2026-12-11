<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\DeleteCategory;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Exceptions\CategoryDestinationMissing;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Http\Cms\CategoryScreen;
use Made\CmsPackage\Http\Requests\Content\DeleteCategoryRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Takes a category away, its articles to the category the editor chose or to none.
 */
final class DeleteCategoryController
{
    public function __invoke(DeleteCategoryRequest $request, Collections $collections, Category $category): RedirectResponse
    {
        $categoryId = CategoryScreen::category($collections, $category);
        $destination = $request->destination();

        try {
            $deleted = DeleteCategory::run($categoryId, $destination);
        } catch (CategoryDestinationMissing) {
            $request->reject('to', 'category_choose');
        } catch (CategoryNotFound $missing) {
            // The category itself went between the route and the lock; a destination that went, or the category
            // itself as destination, is the choice of the editor.
            abort_if($missing->categoryId !== $destination?->categoryId, Response::HTTP_NOT_FOUND);

            $request->reject('to', 'category_destination');
        }

        return CategoriesRedirect::deleted($deleted);
    }
}
