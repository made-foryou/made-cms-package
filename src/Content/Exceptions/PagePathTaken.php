<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Data\PagePath;
use RuntimeException;

final class PagePathTaken extends RuntimeException
{
    /**
     * @param  PagePath  $path  the address another page holds, for whoever proposes a free one (FindFreeSlug)
     */
    private function __construct(public readonly PagePath $path)
    {
        parent::__construct("There is already a page at [{$path->value}].");
    }

    public static function at(PagePath $path): self
    {
        return new self($path);
    }
}
