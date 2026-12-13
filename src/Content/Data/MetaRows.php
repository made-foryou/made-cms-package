<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\MetaFilter;
use Made\CmsPackage\Content\Enums\PageKind;

/**
 * Every page with how it does in Google (ListMetaRows), in menu order, then the articles, and the tree of the pages.
 */
final readonly class MetaRows
{
    /**
     * @param  list<MetaRow>  $rows  the pages in menu order, the pages outside the menu included, then the articles of
     *                               the collections, newest first
     */
    public function __construct(
        public PageTree $tree,
        public array $rows,
    ) {}

    /**
     * The rows of one kind, the pages of the tree or the articles, in the same order; null keeps every row. The round,
     * the filters and their counts then follow that kind.
     */
    public function ofKind(?PageKind $kind): self
    {
        return $kind === null ? $this : new self(
            $this->tree,
            array_values(array_filter($this->rows, static fn (MetaRow $row): bool => $row->kind() === $kind)),
        );
    }

    public function countKind(PageKind $kind): int
    {
        return count($this->ofKind($kind)->rows);
    }

    public function find(int $id): ?MetaRow
    {
        foreach ($this->rows as $row) {
            if ($row->id === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * The points to work through: the pages Google shows without a description or with a text it cuts off, in the
     * order of the rows. The one place for that order, so a priority of its own (visitors, later) replaces only this.
     *
     * @return list<MetaRow>
     */
    public function round(): array
    {
        return array_values(array_filter($this->rows, static fn (MetaRow $row): bool => $row->measure->needsWork()));
    }

    /**
     * The first point after a page in the order of the rows, also when that page is no point (any more) or not among
     * the rows, or null at the end.
     */
    public function nextInRound(int $after): ?int
    {
        $passed = $this->find($after) === null;

        foreach ($this->rows as $row) {
            if ($passed && $row->measure->needsWork()) {
                return $row->id;
            }

            $passed = $passed || $row->id === $after;
        }

        return null;
    }

    /**
     * @return list<MetaRow>
     */
    public function inFilter(MetaFilter $filter): array
    {
        return array_values(array_filter($this->rows, $filter->matches(...)));
    }

    public function count(MetaFilter $filter): int
    {
        return count($this->inFilter($filter));
    }
}
