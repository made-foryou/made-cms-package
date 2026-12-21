<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use RuntimeException;

/**
 * A form cannot open, or a change would leave an open form unable to open: the refusals say why.
 */
final class FormCannotOpen extends RuntimeException
{
    /**
     * @param  non-empty-list<OpenFormRefusal>  $refusals
     */
    private function __construct(
        public readonly int $formId,
        public readonly array $refusals,
    ) {
        $reasons = implode(', ', array_map(static fn (OpenFormRefusal $refusal): string => $refusal->value, $refusals));

        parent::__construct("The form [{$formId}] cannot open: [{$reasons}].");
    }

    /**
     * @param  non-empty-list<OpenFormRefusal>  $refusals
     */
    public static function for(int $formId, array $refusals): self
    {
        return new self($formId, $refusals);
    }
}
