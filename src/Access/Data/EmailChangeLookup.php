<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * Which change of the address a browser of an editor waits for a code of.
 */
final readonly class EmailChangeLookup
{
    public function __construct(
        public int $editorId,
        public string $binding,
    ) {}
}
