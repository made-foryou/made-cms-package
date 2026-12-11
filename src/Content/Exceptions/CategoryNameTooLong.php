<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class CategoryNameTooLong extends RuntimeException
{
    public static function for(string $name, int $limit): self
    {
        return new self(sprintf('The name of a category holds at most %d characters, [%s…] has %d.', $limit, mb_substr($name, 0, $limit), mb_strlen($name)));
    }
}
