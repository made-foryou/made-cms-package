<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Exceptions;

use Made\CmsPackage\Forms\Data\FormDefinition;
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
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function at(string $path, FormDefinitionError $error): self
    {
        return new self($path, $error, "The definition of the form cannot be taken at [{$path}]: [{$error->value}].");
    }

    /**
     * The same refusal, told to the developer of a site whose code sets up the form: which form, and which field by
     * its place and label.
     */
    public function forSetup(string $formKey, FormDefinition $definition): self
    {
        $field = '';

        if (preg_match('/\Afields\.(\d+)\./', $this->path, $matches) === 1) {
            $index = (int) $matches[1];
            $label = trim($definition->fields[$index]->label ?? '');
            $field = ' in field '.($index + 1).($label === '' ? '' : " [{$label}]");
        }

        return new self($this->path, $this->error, "The form [{$formKey}] cannot be set up{$field} at [{$this->path}]: [{$this->error->value}].");
    }
}
