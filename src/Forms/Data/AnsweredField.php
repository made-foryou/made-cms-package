<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\FieldKind;

/**
 * A field of a form with what a visitor answered to it, as a mail shows it.
 */
final readonly class AnsweredField
{
    /**
     * @param  array<string, mixed>  $settings  the settings of the field, which say how its answer reads
     * @param  mixed  $answer  the answer as it was checked, null for a field left empty
     */
    public function __construct(
        public string $label,
        public FieldKind $kind,
        public array $settings,
        public mixed $answer,
    ) {}
}
