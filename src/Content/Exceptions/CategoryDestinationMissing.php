<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * A category that articles have is taken away only after the editor chose where they go: another category or none.
 */
final class CategoryDestinationMissing extends RuntimeException
{
    public static function for(int $categoryId, int $articles): self
    {
        return new self("The category [{$categoryId}] holds {$articles} articles; choose where they go before it is taken away.");
    }
}
