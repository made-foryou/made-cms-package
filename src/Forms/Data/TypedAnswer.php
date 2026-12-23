<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

/**
 * What a visitor typed or chose in a field, unchecked, so the form can show it again.
 */
final readonly class TypedAnswer
{
    /**
     * @param  string|null  $again  the same answer typed a second time, when the field asks it twice
     * @param  string|null  $other  what the visitor wrote down at something else
     * @param  list<string>  $chosen  the options chosen, ChoiceRules::OTHER for something else
     * @param  bool  $ticked  whether a checkbox was ticked
     */
    public function __construct(
        public ?string $text = null,
        public ?string $again = null,
        public ?string $other = null,
        public array $chosen = [],
        public bool $ticked = false,
    ) {}
}
