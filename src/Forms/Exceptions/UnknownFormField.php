<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use RuntimeException;

/**
 * A definition names a field by a key the form does not have, or has only for a field it removed: a removed field
 * never comes back, and a new field never takes its key.
 */
final class UnknownFormField extends RuntimeException
{
    private function __construct(
        public readonly int $formId,
        public readonly string $key,
    ) {
        parent::__construct("The form [{$formId}] has no field [{$key}].");
    }

    public static function in(int $formId, string $key): self
    {
        return new self($formId, $key);
    }
}
