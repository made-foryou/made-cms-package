<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\Category;
use Symfony\Component\HttpFoundation\Response;

/**
 * What every route of the screen Categorieën stands on: the news of the site. A site without news has no categories
 * to manage, and a category of a collection the site does not name is not there; both answer 404.
 */
final class CategoryScreen
{
    /**
     * The key of the collection whose categories the screen manages.
     */
    public static function collection(Collections $collections): string
    {
        $collection = $collections->first();

        abort_if($collection === null, Response::HTTP_NOT_FOUND);

        return $collection->key();
    }

    /**
     * The id of the category of the route, when it belongs to the news of the site.
     */
    public static function category(Collections $collections, Category $category): int
    {
        abort_if($category->collection !== self::collection($collections), Response::HTTP_NOT_FOUND);

        return $category->id;
    }
}
