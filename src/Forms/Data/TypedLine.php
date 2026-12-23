<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * What a visitor filled in at one field, as text to read back or copy.
 */
final readonly class TypedLine
{
    public function __construct(
        public string $label,
        public string $text,
    ) {}
}
