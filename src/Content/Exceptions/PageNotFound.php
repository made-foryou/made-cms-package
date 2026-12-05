<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * No page with this id is on the site: there never was one, or it is deleted.
 */
final class PageNotFound extends RuntimeException
{
    public static function id(int $id): self
    {
        return new self("Page [{$id}] is not on the site.");
    }
}
