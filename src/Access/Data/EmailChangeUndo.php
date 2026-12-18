<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * The token of the link the old address got after a change, used from the browser of the user agent.
 */
final readonly class EmailChangeUndo
{
    public function __construct(
        public string $token,
        public ?string $userAgent,
    ) {}
}
