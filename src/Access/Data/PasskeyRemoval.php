<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor who confirmed it is them and removes one of their passkeys. The user agent only tells the editor
 * in the mail where it was.
 */
final readonly class PasskeyRemoval
{
    public function __construct(
        public Editor $editor,
        public int $passkeyId,
        public ?string $userAgent,
    ) {}
}
