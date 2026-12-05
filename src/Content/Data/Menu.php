<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A menu of the site next to the main menu, as the site names it in made-cms-package.menus.
 */
final readonly class Menu
{
    public function __construct(
        public string $key,
        public string $name,
    ) {}
}
