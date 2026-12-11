<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * The category is not there, or not in this collection: it was taken away or put together with another meanwhile.
 */
final class CategoryNotFound extends RuntimeException
{
    private function __construct(
        public readonly int $categoryId,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function id(int $id): self
    {
        return new self($id, "There is no category [{$id}].");
    }
}
