<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class UnknownMenu extends RuntimeException
{
    public static function key(string $key): self
    {
        return new self("Menu [{$key}] is not one of the menus in made-cms-package.menus.");
    }
}
