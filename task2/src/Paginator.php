<?php

declare(strict_types=1);

namespace App;

class Paginator
{
    private ?string $sortColumn = null;
    private ?string $searchQuery = null;

    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function __construct(
        private array $items,
        private int $perPage = 10,
        private ?PaginatorSort $sort = null,
        private ?PaginatorSearch $search = null,
    ) {
        if ($perPage < 1) {
            throw new \InvalidArgumentException('Items per page must be at least 1.');
        }
    }

    public function sortBy(string $column): static
    {
        $clone = clone $this;
        $clone->sortColumn = $column;

        return $clone;
    }

    public function searchBy(string $query): static
    {
        $clone = clone $this;
        $clone->searchQuery = $query;

        return $clone;
    }

    /**
     * Returns items for the requested page.
     * Assumes $page is a valid page number (validate at the call site).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPage(int $page): array
    {
        $items  = $this->prepareItems();
        $offset = ($page - 1) * $this->perPage;

        return array_values(array_slice($items, $offset, $this->perPage));
    }

    /** Total pages after filtering. Returns 0 when there are no results. */
    public function getTotalPages(): int
    {
        $count = $this->getTotalItems();

        return $count === 0 ? 0 : (int) ceil($count / $this->perPage);
    }

    /** Total items after filtering. */
    public function getTotalItems(): int
    {
        return count($this->filterItems());
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    /** @return array<int, array<string, mixed>> */
    private function filterItems(): array
    {
        if ($this->search === null || $this->searchQuery === null || $this->searchQuery === '') {
            return $this->items;
        }

        return array_values(array_filter(
            $this->items,
            fn (array $row) => $this->search->matches($row, $this->searchQuery),
        ));
    }

    /** @return array<int, array<string, mixed>> */
    private function prepareItems(): array
    {
        $items = $this->filterItems();

        if ($this->sort === null || $this->sortColumn === null) {
            return $items;
        }

        $order = $this->sort->resolveOrder($this->sortColumn);
        $col   = $this->sortColumn;

        usort($items, fn ($a, $b) => $order === SortOrder::Asc
            ? ($a[$col] ?? '') <=> ($b[$col] ?? '')
            : ($b[$col] ?? '') <=> ($a[$col] ?? ''));

        return $items;
    }
}
