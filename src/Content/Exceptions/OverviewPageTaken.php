<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * One page lists the articles of a collection: the overview type of a collection goes to no second page.
 */
final class OverviewPageTaken extends RuntimeException
{
    public static function type(string $type): self
    {
        return new self("Another page lists the articles of the collection of the page type [{$type}] already; one page has that type.");
    }
}
