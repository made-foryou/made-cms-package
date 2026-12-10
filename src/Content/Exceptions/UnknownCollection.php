<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class UnknownCollection extends RuntimeException
{
    public static function key(string $key): self
    {
        return new self("Collection [{$key}] is not in the catalogue.");
    }

    public static function none(): self
    {
        return new self('The site defines no collection: add a class that extends Collection to the folder of made-cms-package.collections.path.');
    }
}
