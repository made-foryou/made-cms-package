<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use Made\CmsPackage\Access\Enums\PasswordRequirement;
use RuntimeException;

final class PasswordRejected extends RuntimeException
{
    /**
     * @param  non-empty-list<PasswordRequirement>  $failed
     */
    private function __construct(
        public readonly array $failed,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * @param  non-empty-list<PasswordRequirement>  $failed
     */
    public static function for(int $editorId, array $failed): self
    {
        $names = implode(', ', array_map(fn (PasswordRequirement $requirement): string => $requirement->value, $failed));

        return new self($failed, "The new password of editor [{$editorId}] does not meet: {$names}.");
    }
}
