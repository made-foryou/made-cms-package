<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Made\CmsPackage\Access\Models\Editor;

/**
 * What the browser answered to the options this browser got for a new passkey, with the name it starts with. The user
 * agent only tells the editor in the mail where it was.
 */
final readonly class PasskeyRegistration
{
    public function __construct(
        public Editor $editor,
        public string $options,
        public string $answer,
        public string $name,
        public ?string $userAgent,
    ) {}
}
