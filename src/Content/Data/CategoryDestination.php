<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * Where the articles of a category go when it is taken away: another category of the collection, or none.
 */
final readonly class CategoryDestination
{
    private function __construct(public ?int $categoryId) {}

    /**
     * The articles keep no category.
     */
    public static function none(): self
    {
        return new self(null);
    }

    public static function category(int $categoryId): self
    {
        return new self($categoryId);
    }
}
