<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\FieldKind;

/**
 * A field of a form as a visitor sees it.
 */
final readonly class ShownField
{
    /**
     * @param  string|null  $help  the explanation under the field; null for none
     * @param  array<string, string|int|true>  $attributes  the attributes of its input (DescribeFieldInput)
     */
    public function __construct(
        public string $key,
        public FieldKind $kind,
        public string $label,
        public ?string $help,
        public bool $required,
        public array $attributes,
        public FieldParts $parts,
    ) {}
}
