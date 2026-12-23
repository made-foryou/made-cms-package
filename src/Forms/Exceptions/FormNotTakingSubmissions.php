<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Enums\FormState;
use RuntimeException;

/**
 * Only an open form takes submissions: a draft and a closed form take nothing.
 */
final class FormNotTakingSubmissions extends RuntimeException
{
    /**
     * @param  FormState|null  $state  how the form stands; null when it is gone
     */
    private function __construct(
        public readonly int $formId,
        public readonly ?FormState $state,
    ) {
        parent::__construct("The form [{$formId}] is not open and takes no submissions.");
    }

    public static function for(int $formId, ?FormState $state): self
    {
        return new self($formId, $state);
    }
}
