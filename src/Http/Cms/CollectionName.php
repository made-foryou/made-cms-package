<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Collections\Collections;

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
}
