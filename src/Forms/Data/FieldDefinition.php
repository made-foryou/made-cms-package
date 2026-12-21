<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\FieldKind;

/**
 * A field of a form as an editor or the code of a site defines it.
 */
final readonly class FieldDefinition
{
    /**
     * @param  string|null  $key  the key of a field the form has; null for a new field, which gets a key from its label
     * @param  string|null  $help  the explanation under the field; null or empty for none
     * @param  array<string, mixed>  $settings  what its kind needs, such as the options of a choice
     */
    public function __construct(
        public FieldKind $kind,
        public string $label,
        public ?string $key = null,
        public ?string $help = null,
        public bool $required = false,
        public array $settings = [],
    ) {}
}
