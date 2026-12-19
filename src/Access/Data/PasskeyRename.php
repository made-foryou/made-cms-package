<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * A new name an editor gives one of their passkeys.
 */
final readonly class PasskeyRename
{
    public function __construct(
        public int $editorId,
        public int $passkeyId,
        public string $name,
    ) {}
}
