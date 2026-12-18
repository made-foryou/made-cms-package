<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Exceptions;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\EmailChangeFailure;
use RuntimeException;

final class EmailChangeRejected extends RuntimeException
{
    /**
     * @param  CarbonImmutable|null  $until  for TooSoon: from when the address can change again
     */
    private function __construct(
        public readonly EmailChangeFailure $failure,
        public readonly ?CarbonImmutable $until,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function for(int $editorId, EmailChangeFailure $failure): self
    {
        return new self($failure, null, "Editor [{$editorId}] could not change the address: {$failure->value}.");
    }

    public static function tooSoon(int $editorId, CarbonImmutable $until): self
    {
        return new self(EmailChangeFailure::TooSoon, $until, "Editor [{$editorId}] can change the address again from {$until->toIso8601String()}.");
    }
}
