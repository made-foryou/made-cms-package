<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use Made\CmsPackage\Access\Enums\ConfirmationFailure;
use RuntimeException;

final class ConfirmationRejected extends RuntimeException
{
    private function __construct(
        public readonly ConfirmationFailure $failure,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function for(int $editorId, ConfirmationFailure $failure): self
    {
        return new self($failure, "Editor [{$editorId}] could not confirm with the {$failure->value}.");
    }
}
