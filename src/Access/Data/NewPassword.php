<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor setting or changing the password. keepRemembered says this browser was remembered, so it stays
 * remembered while every other device is logged out; the user agent only tells the editor in the mail where it was.
 */
final readonly class NewPassword
{
    public function __construct(
        public Editor $editor,
        public string $password,
        public bool $keepRemembered,
        public ?string $userAgent,
    ) {}
}
