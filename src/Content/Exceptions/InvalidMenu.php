<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * A menu in made-cms-package.menus breaks the rules of a definition; a mistake of the developer, not of an editor.
 */
final class InvalidMenu extends RuntimeException
{
    public static function key(int|string $key): self
    {
        return new self("The menu [{$key}] in made-cms-package.menus has an invalid key; use lowercase letters, digits and dashes.");
    }

    public static function main(): self
    {
        return new self('The menu [main] in made-cms-package.menus takes the key of the main menu, which every site has already.');
    }

    public static function name(string $key): self
    {
        return new self("The menu [{$key}] in made-cms-package.menus has no name.");
    }
}
