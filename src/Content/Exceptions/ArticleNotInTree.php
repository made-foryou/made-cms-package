<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

/**
 * An article of a collection stays under its overview page, outside the tree: it never moves, never gets a page type,
 * is never in a menu or tagged, and is never copied into the tree.
 */
final class ArticleNotInTree extends RuntimeException
{
    public static function for(Page $page): self
    {
        return new self("Page [{$page->id}] is an article of the collection [{$page->collection}]; it stays under its overview page, without a type, a menu or tags.");
    }

    public static function copy(Page $page): self
    {
        return new self("Page [{$page->id}] is an article of the collection [{$page->collection}]; DuplicatePage copies the pages of the tree only.");
    }
}
