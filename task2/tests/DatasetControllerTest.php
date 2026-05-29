<?php

declare(strict_types=1);

namespace App\Tests;

use App\Api\DatasetController;
use App\Api\JsonResponse;
use App\Config;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Tests for DatasetController.
 *
 * Public methods are tested directly — DatasetController now throws JsonResponse
 * instead of calling exit(), so no HTTP layer is required.
 */
class DatasetControllerTest extends TestCase
{
    /** Invoke a private or protected method via reflection. */
    private function callPrivate(object $obj, string $method, mixed ...$args): mixed
    {
        $ref = new ReflectionMethod($obj, $method);
        $ref->setAccessible(true);

        return $ref->invoke($obj, ...$args);
    }

    // ---- resolvePagination --------------------------------------------------------

    public function test_resolve_pagination_uses_global_config_defaults(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnMap([
            ['pagination.default_per_page', 10, 15],
            ['pagination.per_page_options', [10, 20, 50], [15, 30]],
        ]);

        $ctrl   = new DatasetController($config);
        $result = $this->callPrivate($ctrl, 'resolvePagination', []);

        $this->assertSame(15, $result['default_per_page']);
        $this->assertSame([15, 30], $result['per_page_options']);
    }

    public function test_resolve_pagination_dataset_overrides_global_config(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnMap([
            ['pagination.default_per_page', 10, 10],
            ['pagination.per_page_options', [10, 20, 50], [10, 20, 50]],
        ]);

        $ctrl   = new DatasetController($config);
        $result = $this->callPrivate($ctrl, 'resolvePagination', [
            'pagination' => [
                'default_per_page' => 5,
                'per_page_options' => [5, 10, 20],
            ],
        ]);

        $this->assertSame(5, $result['default_per_page']);
        $this->assertSame([5, 10, 20], $result['per_page_options']);
    }

    public function test_resolve_pagination_partial_dataset_override(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnMap([
            ['pagination.default_per_page', 10, 10],
            ['pagination.per_page_options', [10, 20, 50], [10, 20, 50]],
        ]);

        $ctrl   = new DatasetController($config);
        // Only override default_per_page — per_page_options should stay global
        $result = $this->callPrivate($ctrl, 'resolvePagination', [
            'pagination' => ['default_per_page' => 5],
        ]);

        $this->assertSame(5, $result['default_per_page']);
        $this->assertSame([10, 20, 50], $result['per_page_options']);
    }

    // ---- resolveParams ------------------------------------------------------------

    /** @return array{per_page_options: list<int>, default_per_page: int} */
    private function makePagination(): array
    {
        return ['default_per_page' => 10, 'per_page_options' => [10, 20, 50]];
    }

    /** @return array<string, array{label: string, sort_enabled: bool}> */
    private function makeColumnConfig(): array
    {
        return [
            'name' => ['label' => 'Name', 'sort_enabled' => true],
            'age'  => ['label' => 'Age',  'sort_enabled' => true],
        ];
    }

    public function test_resolve_params_returns_defaults_when_input_is_empty(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', [], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame(10,    $result['per_page']);
        $this->assertNull($result['sort']);
        $this->assertSame('asc', $result['dir']);
        $this->assertSame(1,     $result['page']);
        $this->assertSame('',    $result['q']);
    }

    public function test_resolve_params_accepts_valid_per_page(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['per_page' => '20'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame(20, $result['per_page']);
    }

    public function test_resolve_params_rejects_per_page_not_in_allowed_list(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['per_page' => '999'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame(10, $result['per_page']); // falls back to default
    }

    public function test_resolve_params_accepts_valid_sort_column(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['sort' => 'name'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame('name', $result['sort']);
    }

    public function test_resolve_params_rejects_unknown_sort_column(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['sort' => 'nonexistent'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertNull($result['sort']);
    }

    public function test_resolve_params_accepts_valid_dir_desc(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['dir' => 'desc'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame('desc', $result['dir']);
    }

    public function test_resolve_params_rejects_invalid_dir_and_falls_back_to_asc(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['dir' => 'sideways'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame('asc', $result['dir']);
    }

    public function test_resolve_params_dir_uses_dataset_sort_order_as_fallback(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', [], $this->makeColumnConfig(), ['sort_order' => 'desc'], $this->makePagination());

        $this->assertSame('desc', $result['dir']);
    }

    public function test_resolve_params_page_is_clamped_to_minimum_of_one(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['page' => '-5'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame(1, $result['page']);
    }

    public function test_resolve_params_page_parses_positive_integer(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['page' => '3'], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame(3, $result['page']);
    }

    public function test_resolve_params_query_is_trimmed(): void
    {
        $ctrl   = new DatasetController($this->createMock(Config::class));
        $result = $this->callPrivate($ctrl, 'resolveParams', ['q' => '  hello world  '], $this->makeColumnConfig(), [], $this->makePagination());

        $this->assertSame('hello world', $result['q']);
    }

    // ---- buildColumnConfig --------------------------------------------------------

    public function test_build_column_config_from_explicit_columns(): void
    {
        $ctrl       = new DatasetController($this->createMock(Config::class));
        $datasetCfg = [
            'columns' => [
                'id'   => ['label' => 'ID',   'sort_enabled' => false],
                'name' => ['label' => 'Name', 'sort_enabled' => true],
            ],
            'search_columns' => ['name'],
        ];

        [$columnConfig, $searchColumns, $items] = $this->callPrivate($ctrl, 'buildColumnConfig', $datasetCfg);

        $this->assertArrayHasKey('id', $columnConfig);
        $this->assertArrayHasKey('name', $columnConfig);
        $this->assertFalse($columnConfig['id']['sort_enabled']);
        $this->assertTrue($columnConfig['name']['sort_enabled']);
        $this->assertSame(['name'], $searchColumns);
        $this->assertSame([], $items);
    }

    public function test_build_column_config_includes_sort_order_when_present(): void
    {
        $ctrl       = new DatasetController($this->createMock(Config::class));
        $datasetCfg = [
            'columns' => [
                'age' => ['label' => 'Age', 'sort_enabled' => true, 'sort_order' => 'desc'],
            ],
        ];

        [$columnConfig] = $this->callPrivate($ctrl, 'buildColumnConfig', $datasetCfg);

        $this->assertArrayHasKey('sort_order', $columnConfig['age']);
        $this->assertSame('desc', $columnConfig['age']['sort_order']);
    }

    public function test_build_column_config_omits_sort_order_when_absent(): void
    {
        $ctrl       = new DatasetController($this->createMock(Config::class));
        $datasetCfg = [
            'columns' => [
                'name' => ['label' => 'Name', 'sort_enabled' => true],
            ],
        ];

        [$columnConfig] = $this->callPrivate($ctrl, 'buildColumnConfig', $datasetCfg);

        $this->assertArrayNotHasKey('sort_order', $columnConfig['name']);
    }

    public function test_build_column_config_auto_derives_columns_from_items(): void
    {
        $ctrl  = new DatasetController($this->createMock(Config::class));
        $items = [
            ['first_name' => 'Anna', 'last_name' => 'Nováková'],
        ];

        [$columnConfig, $searchColumns, $returnedItems] = $this->callPrivate($ctrl, 'buildColumnConfig', [], $items);

        $this->assertArrayHasKey('first_name', $columnConfig);
        $this->assertArrayHasKey('last_name', $columnConfig);
        $this->assertSame('First name', $columnConfig['first_name']['label']);
        $this->assertTrue($columnConfig['first_name']['sort_enabled']);
        $this->assertSame($items, $returnedItems);
        $this->assertSame(['first_name', 'last_name'], $searchColumns);
    }

    public function test_build_column_config_returns_passed_items_unchanged(): void
    {
        $ctrl  = new DatasetController($this->createMock(Config::class));
        $items = [['product' => 'Widget', 'price' => 99]];

        [, , $returnedItems] = $this->callPrivate($ctrl, 'buildColumnConfig', [], $items);

        $this->assertSame($items, $returnedItems);
    }

    public function test_build_column_config_auto_derives_search_columns_from_keys(): void
    {
        $ctrl  = new DatasetController($this->createMock(Config::class));
        $items = [['foo' => 1, 'bar' => 2, 'baz' => 3]];

        [, $searchColumns] = $this->callPrivate($ctrl, 'buildColumnConfig', [], $items);

        $this->assertSame(['foo', 'bar', 'baz'], $searchColumns);
    }

    public function test_build_column_config_auto_derive_handles_empty_items(): void
    {
        $ctrl  = new DatasetController($this->createMock(Config::class));
        $items = [];

        [$columnConfig, $searchColumns, $returnedItems] = $this->callPrivate($ctrl, 'buildColumnConfig', [], $items);

        $this->assertSame([], $columnConfig);
        $this->assertSame([], $searchColumns);
        $this->assertSame([], $returnedItems);
    }

    // ---- public methods via real config -------------------------------------------

    /** Create a controller backed by the real config.yaml. */
    private function makeController(): DatasetController
    {
        return new DatasetController(new Config(__DIR__ . '/../config.yaml'));
    }

    /**
     * Call a public controller method and capture the JsonResponse it throws.
     * @param callable(): never $fn
     */
    private function dispatch(callable $fn): JsonResponse
    {
        try {
            $fn();
        } catch (JsonResponse $r) {
            return $r;
        }
        $this->fail('DatasetController did not throw JsonResponse');
    }

    // listDatasets

    public function test_list_datasets_returns_200_with_all_datasets(): void
    {
        $r   = $this->dispatch(fn() => $this->makeController()->listDatasets());
        $ids = array_column($r->data['data'], 'id');

        $this->assertSame(200, $r->status);
        $this->assertContains('employees', $ids);
        $this->assertContains('empty', $ids);
        $this->assertCount(5, $ids);
    }

    public function test_list_datasets_items_have_id_and_label_keys(): void
    {
        $r    = $this->dispatch(fn() => $this->makeController()->listDatasets());
        $item = $r->data['data'][0];

        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('label', $item);
    }

    // getConfig

    public function test_get_config_employees_returns_columns_and_pagination(): void
    {
        $r    = $this->dispatch(fn() => $this->makeController()->getConfig(['id' => 'employees']));
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $keys = array_column($data['columns'], 'key');
        $this->assertContains('name', $keys);
        $this->assertContains('age', $keys);
        $this->assertArrayHasKey('per_page_options', $data);
        $this->assertArrayHasKey('default_per_page', $data);
    }

    public function test_get_config_empty_dataset_returns_empty_columns(): void
    {
        $r    = $this->dispatch(fn() => $this->makeController()->getConfig(['id' => 'empty']));
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $this->assertSame([], $data['columns']);
        $this->assertSame([], $data['search_columns']);
    }

    public function test_get_config_unknown_dataset_returns_404(): void
    {
        $r = $this->dispatch(fn() => $this->makeController()->getConfig(['id' => 'nonexistent']));

        $this->assertSame(404, $r->status);
        $this->assertArrayHasKey('error', $r->data);
    }

    // postConfig

    public function test_post_config_employees_returns_default_params(): void
    {
        $r    = $this->dispatch(fn() => $this->makeController()->postConfig(['id' => 'employees']));
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $this->assertSame(10,    $data['per_page']);
        $this->assertNull($data['sort']);
        $this->assertSame('asc', $data['dir']);
        $this->assertSame(1,     $data['page']);
        $this->assertSame('',    $data['q']);
    }

    public function test_post_config_empty_dataset_returns_422(): void
    {
        $r = $this->dispatch(fn() => $this->makeController()->postConfig(['id' => 'empty']));

        $this->assertSame(422, $r->status);
        $this->assertArrayHasKey('error', $r->data);
    }

    // getData

    public function test_get_data_employees_returns_paginated_items(): void
    {
        $_GET = [];
        $r    = $this->dispatch(fn() => $this->makeController()->getData(['id' => 'employees']));
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $this->assertSame(62, $data['total']);
        $this->assertSame(1,  $data['page']);
        $this->assertSame(10, $data['per_page']);
        $this->assertCount(10, $data['items']);
    }

    public function test_get_data_employees_search_filters_results(): void
    {
        $_GET = ['q' => 'Praha'];
        $r    = $this->dispatch(fn() => $this->makeController()->getData(['id' => 'employees']));
        $_GET = [];

        $this->assertSame(19, $r->data['data']['total']);
    }

    public function test_get_data_employees_sort_and_pagination(): void
    {
        $_GET = ['sort' => 'name', 'dir' => 'desc', 'per_page' => '20', 'page' => '2'];
        $r    = $this->dispatch(fn() => $this->makeController()->getData(['id' => 'employees']));
        $_GET = [];
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $this->assertSame(2, $data['page']);
        $this->assertSame(20, $data['per_page']);
        $this->assertCount(20, $data['items']);
    }

    public function test_get_data_empty_dataset_returns_empty_response(): void
    {
        $_GET = [];
        $r    = $this->dispatch(fn() => $this->makeController()->getData(['id' => 'empty']));
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $this->assertSame([], $data['items']);
        $this->assertSame(0, $data['total']);
        $this->assertSame(0, $data['total_pages']);
    }

    public function test_get_data_unknown_dataset_returns_404(): void
    {
        $_GET = [];
        $r    = $this->dispatch(fn() => $this->makeController()->getData(['id' => 'nonexistent']));

        $this->assertSame(404, $r->status);
        $this->assertArrayHasKey('error', $r->data);
    }

    public function test_get_data_orders_auto_derives_columns(): void
    {
        $_GET = [];
        $r    = $this->dispatch(fn() => $this->makeController()->getData(['id' => 'orders']));
        $data = $r->data['data'];

        $this->assertSame(200, $r->status);
        $this->assertSame(80, $data['total']);
        $this->assertArrayHasKey('order_number', $data['items'][0]);
    }
}
