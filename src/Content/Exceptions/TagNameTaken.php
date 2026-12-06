<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * Another tag has the name already, in any capitals: the editor may put the two together instead.
 */
final class TagNameTaken extends RuntimeException
{
    private function __construct(
        public readonly int $tagId,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function by(int $tagId, string $name): self
    {
        return new self($tagId, "The tag [{$tagId}] is called [{$name}] already.");
    }
}
