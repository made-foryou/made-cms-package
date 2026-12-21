<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use RuntimeException;

/**
 * Only an open form takes submissions: a draft and a closed form take nothing.
 */
final class FormNotTakingSubmissions extends RuntimeException
{
    private function __construct(
        public readonly int $formId,
    ) {
        parent::__construct("The form [{$formId}] is not open and takes no submissions.");
    }

    public static function for(int $formId): self
    {
        return new self($formId);
    }
}
