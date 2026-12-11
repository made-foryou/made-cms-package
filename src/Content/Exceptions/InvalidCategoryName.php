<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class InvalidCategoryName extends RuntimeException
{
    public static function empty(): self
    {
        return new self('A category needs a name.');
    }
}
