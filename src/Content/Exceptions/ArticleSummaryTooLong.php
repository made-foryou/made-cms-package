<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

final class ArticleSummaryTooLong extends RuntimeException
{
    public static function for(string $summary, int $limit): self
    {
        return new self(sprintf('The summary of an article holds at most %d characters, [%s…] has %d.', $limit, mb_substr($summary, 0, $limit), mb_strlen($summary)));
    }
}
