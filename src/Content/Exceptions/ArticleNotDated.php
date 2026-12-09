<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class ArticleNotDated extends RuntimeException
{
    public static function for(Page $article): self
    {
        return new self("The article [{$article->id}] has no date yet: its first publication gives it one.");
    }
}
