<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\CreateCategory;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\NewCategory;
use Made\CmsPackage\Content\Exceptions\CategoryNameTaken;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Http\Cms\CategoryScreen;
use Made\CmsPackage\Http\Requests\Content\StoreCategoryRequest;
use Made\CmsPackage\Http\Responses\CategoriesRedirect;

final class StoreCategoryController
{
    public function __invoke(StoreCategoryRequest $request, Collections $collections): RedirectResponse
    {
        $collection = CategoryScreen::collection($collections);

        try {
            $category = CreateCategory::run(new NewCategory($collection, $request->name()));
        } catch (CategoryNameTaken $taken) {
            $request->rejectTakenName($taken->name);
        } catch (InvalidCategoryName) {
            $request->reject('name', 'category_required');
        } catch (CategoryNameTooLong) {
            $request->rejectLongName();
        }

        return CategoriesRedirect::added($category);
    }
}
