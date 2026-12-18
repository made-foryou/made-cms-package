<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Enums\LinkReplacementRefusal;
use RuntimeException;

/**
 * The places of a destination do not go to another that a visitor does not reach now, an anchor alone, or itself.
 */
final class LinkReplacementRefused extends RuntimeException
{
    private function __construct(
        public readonly LinkReplacementRefusal $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function because(LinkReplacementRefusal $reason, int $linkId): self
    {
        return new self($reason, "The places of the destination [{$linkId}] cannot go there: {$reason->value}.");
    }
}
