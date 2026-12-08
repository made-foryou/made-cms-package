<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Enums\MetaField;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;

it('holds the summary as one line, its spaces squished', function (): void {
    expect(ArticleSummary::fromString("  De open dag was een succes.\n Kom volgend jaar weer!  ")?->value)
        ->toBe('De open dag was een succes. Kom volgend jaar weer!');
});

it('gives no summary for nothing but spaces', function (?string $raw): void {
    expect(ArticleSummary::fromString($raw))->toBeNull();
})->with(['nothing' => null, 'empty' => '', 'spaces' => "  \n "]);

it('takes as many characters as Google shows of a description', function (): void {
    expect(ArticleSummary::maxLength())->toBe(MetaField::Description->limit())
        ->and(ArticleSummary::fromString(str_repeat('é', ArticleSummary::maxLength()))?->value)->toBe(str_repeat('é', 155));
});

it('refuses a summary longer than that', function (): void {
    ArticleSummary::fromString(str_repeat('a', ArticleSummary::maxLength() + 1));
})->throws(ArticleSummaryTooLong::class, 'at most 155 characters');
