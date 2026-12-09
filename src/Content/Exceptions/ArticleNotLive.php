<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class ArticleNotLive extends RuntimeException
{
    public static function for(Page $article): self
    {
        return new self("The article [{$article->id}] is not on the site, so it cannot be taken off.");
    }
}
