<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Content\Actions\MoveCategory;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryPosition;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Http\Cms\CategoryScreen;
use Made\CmsPackage\Http\Requests\Content\MoveCategoryRequest;
use Made\CmsPackage\Http\Responses\CategoriesResponse;

/**
 * A category at another place in the list, from pages.js; the script reads the screen again for the new list.
 */
final class MoveCategoryController
{
    public function __invoke(MoveCategoryRequest $request, Collections $collections, Category $category): Response
    {
        $categoryId = CategoryScreen::category($collections, $category);

        try {
            MoveCategory::run($categoryId, $request->position());
        } catch (CategoryNotFound) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (InvalidCategoryPosition) {
            $request->reject('position', 'category_position');
        }

        return CategoriesResponse::moved();
    }
}
