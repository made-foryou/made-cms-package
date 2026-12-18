<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use RuntimeException;

final class PasswordNotSet extends RuntimeException
{
    public static function for(int $editorId): self
    {
        return new self("Editor [{$editorId}] has no password to remove.");
    }
}
