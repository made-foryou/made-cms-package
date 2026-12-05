<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class PageNotInMenu extends RuntimeException
{
    public static function for(Page $page, string $menu): self
    {
        return new self("Page [{$page->id}] is not in menu [{$menu}].");
    }
}
