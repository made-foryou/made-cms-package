<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class RemovalDestinationRefused extends RuntimeException
{
    /**
     * The page chosen for the visitors of a page that goes is one they cannot open: the page itself, a draft, a page in
     * the bin or one that is not there.
     */
    public static function for(Page $page, int $destinationId): self
    {
        return new self("Page [{$destinationId}] cannot take the visitors of page [{$page->id}]: it is that page, a draft, deleted or not there.");
    }
}
