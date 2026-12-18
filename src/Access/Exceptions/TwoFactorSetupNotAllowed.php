<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use RuntimeException;

final class TwoFactorSetupNotAllowed extends RuntimeException
{
    public static function alreadyEnabled(int $editorId): self
    {
        return new self("Editor [{$editorId}] already turned two factor on.");
    }

    public static function noPassword(int $editorId): self
    {
        return new self("Editor [{$editorId}] has no password, and two factor asks for a code after the password.");
    }
}
