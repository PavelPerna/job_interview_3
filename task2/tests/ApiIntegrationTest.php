<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for the REST API.
 *
 * These tests require the Docker Compose stack to be running (make up / make rebuild).
 * They are excluded from the default test suite and must be run explicitly:
 *
 *   make integration-test
 *
 * The API is accessed via the nginx service name from inside the PHP container.
 * Override with: API_BASE_URL=http://nginx vendor/bin/phpunit --group integration
 */
#[Group('integration')]
class ApiIntegrationTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = rtrim((string) ($_ENV['API_BASE_URL'] ?? getenv('API_BASE_URL') ?: 'http://nginx'), '/') . '/api';
    }

    // -------------------------------------------------------------------------
    // HTTP helper
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $body
     * @return array{status: int, json: mixed}
     */
    private function request(string $method, string $path, array $body = []): array
    {
        $url     = $this->base . $path;
        $options = [
            'http' => [
                'method'        => $method,
                'header'        => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content'       => $method === 'POST' ? (string) json_encode($body) : '',
                'ignore_errors' => true,
            ],
        ];

        $raw = file_get_contents($url, false, stream_context_create($options));

        $status = 200;
        /** @var string[] $http_response_header */
        if (!empty($http_response_header[0]) && preg_match('#HTTP/[\d.]+ (\d+)#', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }

        return [
            'status' => $status,
            'json'   => json_decode((string) $raw, true),
        ];
    }

    private function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    private function post(string $path, array $body = []): array
    {
        return $this->request('POST', $path, $body);
    }

    // -------------------------------------------------------------------------
    // GET /api/datasets — listDatasets
    // -------------------------------------------------------------------------

    public function test_list_datasets_returns_200(): void
    {
        $r = $this->get('/datasets');

        $this->assertSame(200, $r['status']);
    }

    public function test_list_datasets_returns_data_array(): void
    {
        $r = $this->get('/datasets');

        $this->assertIsArray($r['json']['data'] ?? null);
    }

    public function test_list_datasets_contains_expected_datasets(): void
    {
        $r   = $this->get('/datasets');
        $ids = array_column($r['json']['data'], 'id');

        $this->assertContains('employees', $ids);
        $this->assertContains('products', $ids);
        $this->assertContains('cities', $ids);
        $this->assertContains('orders', $ids);
        $this->assertContains('empty', $ids);
    }

    public function test_list_datasets_items_have_id_and_label(): void
    {
        $r    = $this->get('/datasets');
        $item = $r['json']['data'][0] ?? null;

        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('label', $item);
    }

    // -------------------------------------------------------------------------
    // GET /api/datasets/{id}/config — getConfig
    // -------------------------------------------------------------------------

    public function test_get_config_employees_returns_200(): void
    {
        $r = $this->get('/datasets/employees/config');

        $this->assertSame(200, $r['status']);
    }

    public function test_get_config_employees_has_all_columns(): void
    {
        $r       = $this->get('/datasets/employees/config');
        $columns = array_column($r['json']['data']['columns'] ?? [], null, 'key');

        $this->assertArrayHasKey('id', $columns);
        $this->assertArrayHasKey('name', $columns);
        $this->assertArrayHasKey('city', $columns);
        $this->assertArrayHasKey('role', $columns);
        $this->assertArrayHasKey('age', $columns);
    }

    public function test_get_config_employees_has_pagination_info(): void
    {
        $r    = $this->get('/datasets/employees/config');
        $data = $r['json']['data'];

        $this->assertArrayHasKey('per_page_options', $data);
        $this->assertArrayHasKey('default_per_page', $data);
        $this->assertArrayHasKey('default_sort_dir', $data);
    }

    public function test_get_config_employees_sort_enabled_flags(): void
    {
        $r       = $this->get('/datasets/employees/config');
        $columns = array_column($r['json']['data']['columns'], null, 'key');

        $this->assertFalse($columns['id']['sort_enabled']);
        $this->assertTrue($columns['name']['sort_enabled']);
    }

    public function test_get_config_employees_age_has_sort_order(): void
    {
        $r       = $this->get('/datasets/employees/config');
        $columns = array_column($r['json']['data']['columns'], null, 'key');

        $this->assertSame('desc', $columns['age']['sort_order'] ?? null);
    }

    public function test_get_config_empty_dataset_returns_empty_columns(): void
    {
        $r    = $this->get('/datasets/empty/config');
        $data = $r['json']['data'];

        $this->assertSame(200, $r['status']);
        $this->assertSame([], $data['columns']);
        $this->assertSame([], $data['search_columns']);
    }

    public function test_get_config_unknown_dataset_returns_404(): void
    {
        $r = $this->get('/datasets/nonexistent/config');

        $this->assertSame(404, $r['status']);
        $this->assertArrayHasKey('error', $r['json']);
    }

    public function test_get_config_cities_uses_dataset_pagination(): void
    {
        $r    = $this->get('/datasets/cities/config');
        $data = $r['json']['data'];

        // cities overrides global pagination
        $this->assertSame(5, $data['default_per_page']);
        $this->assertContains(5, $data['per_page_options']);
    }

    // -------------------------------------------------------------------------
    // POST /api/datasets/{id}/config — postConfig
    // -------------------------------------------------------------------------

    public function test_post_config_employees_returns_200_with_empty_body(): void
    {
        $r = $this->post('/datasets/employees/config');

        $this->assertSame(200, $r['status']);
    }

    public function test_post_config_employees_returns_default_params(): void
    {
        $r    = $this->post('/datasets/employees/config');
        $data = $r['json']['data'];

        $this->assertSame(10,    $data['per_page']);
        $this->assertNull($data['sort']);
        $this->assertSame('asc', $data['dir']);
        $this->assertSame(1,     $data['page']);
        $this->assertSame('',    $data['q']);
    }

    public function test_post_config_employees_accepts_valid_sort_and_dir(): void
    {
        $r    = $this->post('/datasets/employees/config', ['sort' => 'name', 'dir' => 'desc']);
        $data = $r['json']['data'];

        $this->assertSame('name', $data['sort']);
        $this->assertSame('desc', $data['dir']);
    }

    public function test_post_config_employees_rejects_unknown_sort_column(): void
    {
        $r = $this->post('/datasets/employees/config', ['sort' => 'nonexistent']);

        $this->assertNull($r['json']['data']['sort']);
    }

    public function test_post_config_employees_rejects_invalid_dir(): void
    {
        $r = $this->post('/datasets/employees/config', ['dir' => 'sideways']);

        $this->assertSame('asc', $r['json']['data']['dir']);
    }

    public function test_post_config_employees_accepts_valid_per_page(): void
    {
        $r = $this->post('/datasets/employees/config', ['per_page' => 20]);

        $this->assertSame(20, $r['json']['data']['per_page']);
    }

    public function test_post_config_empty_dataset_returns_422(): void
    {
        $r = $this->post('/datasets/empty/config');

        $this->assertSame(422, $r['status']);
        $this->assertArrayHasKey('error', $r['json']);
    }

    // -------------------------------------------------------------------------
    // GET /api/datasets/{id}/data — getData
    // -------------------------------------------------------------------------

    public function test_get_data_employees_returns_200(): void
    {
        $r = $this->get('/datasets/employees/data');

        $this->assertSame(200, $r['status']);
    }

    public function test_get_data_employees_has_pagination_envelope(): void
    {
        $r    = $this->get('/datasets/employees/data');
        $data = $r['json']['data'];

        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total_pages', $data);
        $this->assertArrayHasKey('from', $data);
        $this->assertArrayHasKey('to', $data);
    }

    public function test_get_data_employees_default_page_has_10_items(): void
    {
        $r    = $this->get('/datasets/employees/data');
        $data = $r['json']['data'];

        $this->assertSame(1, $data['page']);
        $this->assertSame(10, $data['per_page']);
        $this->assertCount(10, $data['items']);
    }

    public function test_get_data_employees_total_is_62(): void
    {
        $r = $this->get('/datasets/employees/data');

        $this->assertSame(62, $r['json']['data']['total']);
    }

    public function test_get_data_employees_from_and_to_are_correct(): void
    {
        $r    = $this->get('/datasets/employees/data');
        $data = $r['json']['data'];

        $this->assertSame(1, $data['from']);
        $this->assertSame(10, $data['to']);
    }

    public function test_get_data_employees_page_2_returns_next_items(): void
    {
        // per_page=20 is in the valid options for employees [10, 20, 50]
        $r    = $this->get('/datasets/employees/data?page=2&per_page=20');
        $data = $r['json']['data'];

        $this->assertSame(2, $data['page']);
        $this->assertSame(20, $data['per_page']);
        $this->assertCount(20, $data['items']);
        $this->assertSame(21, $data['from']);
        $this->assertSame(40, $data['to']);
    }

    public function test_get_data_employees_search_filters_results(): void
    {
        $r    = $this->get('/datasets/employees/data?q=Praha');
        $data = $r['json']['data'];

        // Praha employees: 19
        $this->assertSame(19, $data['total']);
        $this->assertGreaterThan(0, count($data['items']));
    }

    public function test_get_data_employees_sort_asc_orders_results(): void
    {
        $r     = $this->get('/datasets/employees/data?sort=name&dir=asc&per_page=62');
        $names = array_column($r['json']['data']['items'], 'name');
        $sorted = $names;
        sort($sorted, SORT_LOCALE_STRING);

        $this->assertSame($sorted, $names);
    }

    public function test_get_data_employees_sort_desc_orders_results(): void
    {
        $r     = $this->get('/datasets/employees/data?sort=name&dir=desc&per_page=62');
        $names = array_column($r['json']['data']['items'], 'name');
        $reversed = $names;
        rsort($reversed, SORT_LOCALE_STRING);

        $this->assertSame($reversed, $names);
    }

    public function test_get_data_empty_dataset_returns_empty_items(): void
    {
        $r    = $this->get('/datasets/empty/data');
        $data = $r['json']['data'];

        $this->assertSame(200, $r['status']);
        $this->assertSame([], $data['items']);
        $this->assertSame(0, $data['total']);
        $this->assertSame(0, $data['total_pages']);
    }

    public function test_get_data_unknown_dataset_returns_404(): void
    {
        $r = $this->get('/datasets/nonexistent/data');

        $this->assertSame(404, $r['status']);
        $this->assertArrayHasKey('error', $r['json']);
    }

    public function test_get_data_orders_auto_derived_columns(): void
    {
        // orders dataset has no explicit columns — auto-derived from data keys
        $r    = $this->get('/datasets/orders/data');
        $data = $r['json']['data'];

        $this->assertSame(200, $r['status']);
        $this->assertSame(80, $data['total']);
        $this->assertArrayHasKey('order_number', $data['items'][0]);
        $this->assertArrayHasKey('customer_name', $data['items'][0]);
    }

    public function test_get_data_page_clamped_when_exceeds_total_pages(): void
    {
        $r    = $this->get('/datasets/employees/data?page=9999');
        $data = $r['json']['data'];

        // should clamp to last page, not return empty items
        $this->assertSame(200, $r['status']);
        $this->assertGreaterThan(0, count($data['items']));
    }
}
