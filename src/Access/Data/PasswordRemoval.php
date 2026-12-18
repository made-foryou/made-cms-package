<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * A logged-in editor removing the password, to log in with a code by mail from then on. keepRemembered says this
 * browser was remembered, so it stays remembered while every other device is logged out; the user agent only tells
 * the editor in the mail where it was.
 */
final readonly class PasswordRemoval
{
    public function __construct(
        public Editor $editor,
        public bool $keepRemembered,
        public ?string $userAgent,
    ) {}
}
