<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Enums\SvgRefusal;
use RuntimeException;

final class SvgRefused extends RuntimeException
{
    private function __construct(
        public readonly SvgRefusal $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function because(SvgRefusal $reason): self
    {
        return new self($reason, "The svg is refused: {$reason->value}.");
    }
}
