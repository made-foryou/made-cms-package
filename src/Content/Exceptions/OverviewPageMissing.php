<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * An article lives under the page that lists the articles of its collection: without that page there is no article.
 */
final class OverviewPageMissing extends RuntimeException
{
    public static function for(string $collection): self
    {
        return new self("No page lists the articles of the collection [{$collection}]; give a page its overview type first.");
    }
}
