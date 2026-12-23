<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Made\CmsPackage\Forms\Enums\FormState;

/**
 * A form as a visitor sees it on a page of the site.
 */
final readonly class ShownForm
{
    /**
     * @param  string|null  $thanksMessage  the text a visitor reads after sending; null for the default text
     * @param  list<ShownField>  $fields  the current fields in their order; none for a closed form
     */
    public function __construct(
        public string $key,
        public FormState $state,
        public ?string $thanksMessage,
        public array $fields,
    ) {}
}
