<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use RuntimeException;

/**
 * A draft cannot close: it never took submissions.
 */
final class FormNotOpen extends RuntimeException
{
    private function __construct(
        public readonly int $formId,
    ) {
        parent::__construct("The form [{$formId}] is a draft and cannot close.");
    }

    public static function for(int $formId): self
    {
        return new self($formId);
    }
}
