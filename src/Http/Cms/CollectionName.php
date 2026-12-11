<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Strips\Emphasis;

/**
 * The name of the collection of an article, the same on every screen that lists articles next to the pages.
 */
final class CollectionName
{
    /**
     * Its label ("Nieuws"), and its key for a collection the site no longer defines, whose articles still stand.
     */
    public static function of(Collections $collections, string $key): string
    {
        return $collections->has($key) ? $collections->find($key)->label() : $key;
    }

    /**
     * The name of a page in a list of pages and articles: its title without the stars of emphasis, an article after the
     * name of its collection ("Nieuws › De open dag").
     */
    public static function page(Collections $collections, string $title, ?string $collection, string $locale): string
    {
        $title = Emphasis::plain($title);

        return $collection === null ? $title : (string) __('made-cms-package::news.in_collection', [
            'collection' => self::of($collections, $collection),
            'title' => $title,
        ], $locale);
    }
}
