<?php

declare(strict_types=1);

namespace App\Tests;

use App\Paginator;
use App\PaginatorSearch;
use App\PaginatorSort;
use App\SortOrder;
use PHPUnit\Framework\TestCase;

class PaginatorTest extends TestCase
{
    // ---- helpers ----

    /** @return array<int, array<string, mixed>> */
    private function makeItems(int $count): array
    {
        $items = [];
        for ($i = 1; $i <= $count; $i++) {
            $items[] = ['id' => $i, 'name' => "Item $i"];
        }

        return $items;
    }

    // ---- PaginatorSort ----

    public function test_sort_is_enabled_for_configured_column(): void
    {
        $sort = new PaginatorSort(SortOrder::Asc, [
            'name' => ['sort_enabled' => true],
            'id'   => ['sort_enabled' => false],
        ]);

        $this->assertTrue($sort->isEnabled('name'));
        $this->assertFalse($sort->isEnabled('id'));
        $this->assertFalse($sort->isEnabled('unknown'));
    }

    public function test_sort_resolve_order_follows_global_by_default(): void
    {
        $sort = new PaginatorSort(SortOrder::Asc, ['name' => ['sort_enabled' => true]]);

        $this->assertSame(SortOrder::Asc, $sort->resolveOrder('name'));
    }

    public function test_sort_resolve_order_returns_global_sort_order(): void
    {
        // Column-level sort_order in config is only a default hint; resolveOrder always returns the global sort_order.
        $sort = new PaginatorSort(SortOrder::Asc, ['age' => ['sort_enabled' => true, 'sort_order' => 'desc']]);

        $this->assertSame(SortOrder::Asc, $sort->resolveOrder('age'));
    }

    // ---- PaginatorSearch ----

    public function test_search_matches_substring(): void
    {
        $search = new PaginatorSearch(['name', 'city']);

        $this->assertTrue($search->matches(['name' => 'Tomáš Novák', 'city' => 'Praha'], 'novák'));
    }

    public function test_search_is_case_insensitive(): void
    {
        $search = new PaginatorSearch(['name']);

        $this->assertTrue($search->matches(['name' => 'TOMÁŠ NOVÁK'], 'tomáš'));
    }

    public function test_search_returns_false_when_no_match(): void
    {
        $search = new PaginatorSearch(['name']);

        $this->assertFalse($search->matches(['name' => 'Tomáš Novák'], 'xyz'));
    }

    public function test_search_only_checks_configured_columns(): void
    {
        $search = new PaginatorSearch(['name']);

        // 'city' not in columns → should not match even if query is there
        $this->assertFalse($search->matches(['name' => 'Tomáš', 'city' => 'Praha'], 'Praha'));
    }

    // ---- Paginator ----

    public function test_invalid_per_page_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Paginator([], 0);
    }

    public function test_empty_array_gives_zero_pages_and_items(): void
    {
        $p = new Paginator([], 10);

        $this->assertSame(0, $p->getTotalPages());
        $this->assertSame(0, $p->getTotalItems());
    }

    public function test_get_first_page_returns_correct_items(): void
    {
        $p = new Paginator($this->makeItems(25), 10);

        $page = $p->getPage(1);

        $this->assertCount(10, $page);
        $this->assertSame(1, $page[0]['id']);
        $this->assertSame(10, $page[9]['id']);
    }

    public function test_last_page_is_partial(): void
    {
        $p = new Paginator($this->makeItems(25), 10);

        $page = $p->getPage(3);

        $this->assertCount(5, $page);
        $this->assertSame(21, $page[0]['id']);
    }

    public function test_total_pages_calculation(): void
    {
        $this->assertSame(3, (new Paginator($this->makeItems(25), 10))->getTotalPages());
        $this->assertSame(1, (new Paginator($this->makeItems(10), 10))->getTotalPages());
        $this->assertSame(1, (new Paginator($this->makeItems(1), 10))->getTotalPages());
        $this->assertSame(2, (new Paginator($this->makeItems(11), 10))->getTotalPages());
    }

    public function test_sort_by_returns_new_instance(): void
    {
        $p      = new Paginator($this->makeItems(5), 10);
        $sorted = $p->sortBy('name');

        $this->assertNotSame($p, $sorted);
    }

    public function test_search_by_returns_new_instance(): void
    {
        $p        = new Paginator($this->makeItems(5), 10);
        $searched = $p->searchBy('foo');

        $this->assertNotSame($p, $searched);
    }

    public function test_search_by_filters_items(): void
    {
        $data = [
            ['id' => 1, 'name' => 'Praha'],
            ['id' => 2, 'name' => 'Brno'],
            ['id' => 3, 'name' => 'Plzeň'],
        ];
        $p = (new Paginator($data, 10, search: new PaginatorSearch(['name'])))->searchBy('rn');

        $this->assertSame(1, $p->getTotalItems());
        $this->assertSame(2, $p->getPage(1)[0]['id']);
    }

    public function test_total_pages_reflects_filtered_count(): void
    {
        $data = array_fill(0, 30, ['name' => 'Praha']);
        $data = array_merge($data, [['name' => 'Brno']]);

        $p = (new Paginator($data, 10, search: new PaginatorSearch(['name'])))->searchBy('Brno');

        $this->assertSame(1, $p->getTotalPages());
        $this->assertSame(1, $p->getTotalItems());
    }

    public function test_sort_asc(): void
    {
        $data = [
            ['id' => 1, 'name' => 'Zdeněk'],
            ['id' => 2, 'name' => 'Adam'],
            ['id' => 3, 'name' => 'Milan'],
        ];
        $sort = new PaginatorSort(SortOrder::Asc, ['name' => ['sort_enabled' => true]]);
        $page = (new Paginator($data, 10, sort: $sort))->sortBy('name')->getPage(1);

        $this->assertSame('Adam', $page[0]['name']);
        $this->assertSame('Milan', $page[1]['name']);
        $this->assertSame('Zdeněk', $page[2]['name']);
    }

    public function test_sort_with_column_sort_order_desc(): void
    {
        $data = [
            ['id' => 1, 'age' => 25],
            ['id' => 2, 'age' => 40],
            ['id' => 3, 'age' => 30],
        ];
        // Client/global direction (Desc) always wins — column sort_order config is only a default hint.
        $sort = new PaginatorSort(SortOrder::Desc, ['age' => ['sort_enabled' => true, 'sort_order' => 'desc']]);
        $page = (new Paginator($data, 10, sort: $sort))->sortBy('age')->getPage(1);

        $this->assertSame(40, $page[0]['age']);
        $this->assertSame(25, $page[2]['age']);
    }

    public function test_search_and_sort_combined(): void
    {
        $data = [
            ['id' => 1, 'name' => 'Karel', 'city' => 'Praha'],
            ['id' => 2, 'name' => 'Anna',  'city' => 'Praha'],
            ['id' => 3, 'name' => 'Bořek', 'city' => 'Brno'],
        ];
        $sort   = new PaginatorSort(SortOrder::Asc, ['name' => ['sort_enabled' => true]]);
        $search = new PaginatorSearch(['city']);

        $p    = (new Paginator($data, 10, sort: $sort, search: $search))->searchBy('Praha')->sortBy('name');
        $page = $p->getPage(1);

        $this->assertCount(2, $page);
        $this->assertSame('Anna', $page[0]['name']);
        $this->assertSame('Karel', $page[1]['name']);
    }

    // ---- Paginator::getPerPage ----

    public function test_get_per_page_returns_configured_value(): void
    {
        $p = new Paginator($this->makeItems(5), 25);

        $this->assertSame(25, $p->getPerPage());
    }

    // ---- PaginatorSort getters ----

    public function test_paginator_sort_get_sort_order_returns_configured_order(): void
    {
        $sort = new PaginatorSort(SortOrder::Desc, []);

        $this->assertSame(SortOrder::Desc, $sort->getSortOrder());
    }

    public function test_paginator_sort_get_columns_returns_configured_columns(): void
    {
        $columns = ['name' => ['sort_enabled' => true], 'age' => ['sort_enabled' => false]];
        $sort    = new PaginatorSort(SortOrder::Asc, $columns);

        $this->assertSame($columns, $sort->getColumns());
    }

    // ---- PaginatorSearch getters ----

    public function test_paginator_search_get_columns_returns_configured_columns(): void
    {
        $search = new PaginatorSearch(['name', 'city']);

        $this->assertSame(['name', 'city'], $search->getColumns());
    }
}
