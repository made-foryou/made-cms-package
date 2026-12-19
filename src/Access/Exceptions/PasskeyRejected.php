<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use Made\CmsPackage\Access\Enums\PasskeyFailure;
use RuntimeException;

final class PasskeyRejected extends RuntimeException
{
    private function __construct(
        public readonly PasskeyFailure $failure,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function for(int $editorId, PasskeyFailure $failure): self
    {
        return new self($failure, "Editor [{$editorId}] could not change a passkey: {$failure->value}.");
    }
}
