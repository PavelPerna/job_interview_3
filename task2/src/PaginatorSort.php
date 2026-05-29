<?php

declare(strict_types=1);

namespace App;

class PaginatorSort
{
    /**
     * @param array<string, array{sort_enabled: bool, sort_order?: string}> $columns
     */
    public function __construct(
        private SortOrder $sort_order = SortOrder::Asc,
        private array $columns = [],
    ) {
    }

    public function isEnabled(string $column): bool
    {
        return $this->columns[$column]['sort_enabled'] ?? false;
    }

    /**
     * Returns the effective sort direction for a given column.
     * The globally-set sort_order (from the client request) always takes priority.
     * Column-level sort_order in config is only a default hint used before the client picks a direction.
     */
    public function resolveOrder(string $column): SortOrder
    {
        return $this->sort_order;
    }

    public function getSortOrder(): SortOrder
    {
        return $this->sort_order;
    }

    /**
     * @return array<string, array{sort_enabled: bool, sort_order?: string}>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }
}
