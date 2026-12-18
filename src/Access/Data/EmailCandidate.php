<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

/**
 * An address someone wants to give an editor, as typed.
 */
final readonly class EmailCandidate
{
    public function __construct(
        public string $email,
    ) {}
}
