<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor confirming it is them with the password, and with a code from the app or a recovery code when
 * two factor is on. The user agent only tells the editor in the mail where a recovery code was used.
 */
final readonly class PasswordConfirmation
{
    public function __construct(
        public Editor $editor,
        public string $password,
        public ?string $twoFactorCode = null,
        public ?string $recoveryCode = null,
        public ?string $userAgent = null,
    ) {}
}
