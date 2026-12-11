<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * Another category of the collection has the name already, in any capitals: renaming may put the two together instead.
 */
final class CategoryNameTaken extends RuntimeException
{
    private function __construct(
        public readonly int $categoryId,
        public readonly string $name,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function by(int $categoryId, string $name): self
    {
        return new self($categoryId, $name, "The category [{$categoryId}] is called [{$name}] already.");
    }
}
