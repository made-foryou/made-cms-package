<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class InvalidTagName extends RuntimeException
{
    public static function empty(): self
    {
        return new self('A tag needs a name.');
    }
}
