<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class ArticleDateInFuture extends RuntimeException
{
    public static function for(Page $article, string $day): self
    {
        return new self("The article [{$article->id}] cannot be dated [{$day}], a day after today: plan its publication instead.");
    }
}
