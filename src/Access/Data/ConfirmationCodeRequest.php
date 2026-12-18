<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor asking for a code by mail to confirm it is them. The binding is a secret of this browser's
 * session: only this browser can use the code. The user agent only tells the editor in the mail where it was asked for.
 */
final readonly class ConfirmationCodeRequest
{
    public function __construct(
        public Editor $editor,
        public string $binding,
        public ?string $userAgent,
    ) {}
}
