<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class NotAnArticle extends RuntimeException
{
    public static function for(Page $page): self
    {
        return new self("The page [{$page->id}] is no article of a collection, so it has no author, date, summary or photo.");
    }
}
