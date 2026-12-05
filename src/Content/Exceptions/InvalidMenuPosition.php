<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class InvalidMenuPosition extends RuntimeException
{
    public static function for(Page $page, string $menu, int $position, int $max): self
    {
        return new self("Place [{$position}] is outside menu [{$menu}] for page [{$page->id}]; use 0 to {$max}.");
    }
}
