<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Enums\ConversionRefusal;
use Made\CmsPackage\Content\Models\Page;
use RuntimeException;

final class PageNotConvertible extends RuntimeException
{
    private function __construct(
        public readonly ConversionRefusal $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function because(ConversionRefusal $reason, Page $page): self
    {
        return new self($reason, "Page [{$page->id}] cannot become an article: {$reason->value}.");
    }
}
