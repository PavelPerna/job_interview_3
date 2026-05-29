<?php

declare(strict_types=1);

namespace App;

class PaginatorSearch
{
    /** @param string[] $columns Columns to include in search */
    public function __construct(
        private array $columns = [],
    ) {
    }

    /** @param array<string, mixed> $row */
    public function matches(array $row, string $query): bool
    {
        $query = mb_strtolower($query);

        foreach ($this->columns as $col) {
            if (isset($row[$col]) && str_contains(mb_strtolower((string) $row[$col]), $query)) {
                return true;
            }
        }

        return false;
    }

    /** @return string[] */
    public function getColumns(): array
    {
        return $this->columns;
    }
}
