<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Enums\MetaField;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;

/**
 * One or two sentences of an article for the list of articles, as one line: at most as many characters as Google shows
 * of a description, so the summary of an article is never too long where it stands in for one.
 */
final readonly class ArticleSummary
{
    private function __construct(public string $value) {}

    public static function maxLength(): int
    {
        return MetaField::Description->limit();
    }

    /**
     * Null for nothing but spaces: the article has no summary of its own.
     *
     * @throws ArticleSummaryTooLong when the summary is longer than maxLength()
     */
    public static function fromString(?string $raw): ?self
    {
        $summary = Str::squish((string) $raw);

        if ($summary === '') {
            return null;
        }

        if (mb_strlen($summary) > self::maxLength()) {
            throw ArticleSummaryTooLong::for($summary, self::maxLength());
        }

        return new self($summary);
    }
}
