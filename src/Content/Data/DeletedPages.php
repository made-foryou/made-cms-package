<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The deleted pages that can still be restored, most recently deleted first.
 */
final readonly class DeletedPages
{
    /**
     * @param  list<DeletedPage>  $pages
     */
    public function __construct(public array $pages) {}

    public function isEmpty(): bool
    {
        return $this->pages === [];
    }

    /**
     * Only the pages of the tree, which the pages screen brings back.
     */
    public function inTree(): self
    {
        return new self(array_values(array_filter($this->pages, static fn (DeletedPage $page): bool => $page->collection === null)));
    }

    /**
     * Only the articles of a collection, which the news screen brings back.
     */
    public function ofCollection(string $collection): self
    {
        return new self(array_values(array_filter($this->pages, static fn (DeletedPage $page): bool => $page->collection === $collection)));
    }

    /**
     * @return list<array{id: int, title: string, slug: string, former_path: string, status: string, deleted_at: string, parent_id: int|null, parent_deleted: bool, collection: string|null}>
     */
    public function toArray(): array
    {
        return array_map(static fn (DeletedPage $page): array => $page->toArray(), $this->pages);
    }
}
