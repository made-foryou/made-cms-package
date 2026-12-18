<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * The token of a link to undo a change of an address, as it was opened.
 */
final readonly class EmailUndoLink
{
    public function __construct(
        public string $token,
    ) {}
}
