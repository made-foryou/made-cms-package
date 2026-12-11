<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class InvalidCategoryPosition extends RuntimeException
{
    public static function for(int $categoryId, int $position, int $last): self
    {
        return new self("The category [{$categoryId}] cannot go to place [{$position}]; the places run from 0 to {$last}.");
    }
}
