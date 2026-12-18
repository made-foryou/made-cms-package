<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * The first code from the authenticator app for the secret it scanned, proving the app was set up right. The user
 * agent only tells the editor in the mail where it was.
 */
final readonly class TwoFactorConfirmation
{
    public function __construct(
        public Editor $editor,
        public string $secret,
        public string $code,
        public ?string $userAgent,
    ) {}
}
