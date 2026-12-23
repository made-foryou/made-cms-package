<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * What a field shows a visitor besides its label, its explanation and its input. What the kind of the field does not
 * have stays empty.
 */
final readonly class FieldParts
{
    /**
     * @param  list<string>  $options  what a choice, choices or select lets the visitor choose from
     * @param  bool  $other  whether the visitor may write down something else than the options
     * @param  bool  $twice  whether the visitor types the answer twice
     * @param  string|null  $unit  the word after a number
     * @param  string|null  $placeholder  what a select shows while nothing is chosen; null for the default text
     * @param  int|null  $counted  the most characters a long text counts towards; null when it does not count
     * @param  int|null  $linkId  the destination (cms_links) behind the text of a checkbox
     */
    public function __construct(
        public array $options = [],
        public bool $other = false,
        public bool $twice = false,
        public ?string $unit = null,
        public ?string $placeholder = null,
        public ?int $counted = null,
        public ?int $linkId = null,
    ) {}
}
