<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

/**
 * The overview page of a collection keeps its type and its place in the site while articles hang under it.
 */
final class PageHasArticles extends RuntimeException
{
    public static function for(Page $page): self
    {
        return new self("Page [{$page->id}] lists articles of a collection that hang under it; it keeps its type and cannot be deleted while they are there.");
    }
}
