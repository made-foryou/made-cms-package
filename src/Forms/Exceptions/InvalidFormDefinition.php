<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use RuntimeException;

/**
 * A definition of a form that cannot be taken: the path says where (name, fields.2.label), the error what.
 */
final class InvalidFormDefinition extends RuntimeException
{
    private function __construct(
        public readonly string $path,
        public readonly FormDefinitionError $error,
    ) {
        parent::__construct("The definition of the form cannot be taken at [{$path}]: [{$error->value}].");
    }

    public static function at(string $path, FormDefinitionError $error): self
    {
        return new self($path, $error);
    }
}
