<?php

declare(strict_types=1);

namespace App\Api;

use App\Config;
use App\Paginator;
use App\PaginatorSearch;
use App\PaginatorSort;
use App\SortOrder;

class DatasetController
{
    public function __construct(private readonly Config $config) {}

    public function listDatasets(): never
    {
        /** @var array<string, array{label: string}> $datasets */
        $datasets = $this->config->get('datasets', []);
        $result = [];
        foreach ($datasets as $id => $ds) {
            $result[] = ['id' => $id, 'label' => $ds['label']];
        }
        $this->json(['data' => $result]);
    }

    /** @param array<string, string> $params */
    public function getConfig(array $params): never
    {
        $id = $params['id'];
        $datasetCfg = $this->requireDataset($id);
        $pagination = $this->resolvePagination($datasetCfg);

        if (!isset($datasetCfg['file'])) {
            $this->json([
                'data' => [
                    'label'            => $datasetCfg['label'],
                    'columns'          => [],
                    'search_columns'   => [],
                    'per_page_options' => $pagination['per_page_options'],
                    'default_per_page' => $pagination['default_per_page'],
                    'default_sort_dir' => 'asc',
                ],
            ]);
        }

        [$columnConfig, $searchColumns] = $this->buildColumnConfig($datasetCfg);

        $columns = [];
        foreach ($columnConfig as $key => $col) {
            $entry = ['key' => $key, 'label' => $col['label'], 'sort_enabled' => $col['sort_enabled']];
            if (isset($col['sort_order'])) {
                $entry['sort_order'] = $col['sort_order'];
            }
            $columns[] = $entry;
        }

        $this->json([
            'data' => [
                'label'            => $datasetCfg['label'],
                'columns'          => $columns,
                'search_columns'   => $searchColumns,
                'per_page_options' => $pagination['per_page_options'],
                'default_per_page' => $pagination['default_per_page'],
                'default_sort_dir' => $datasetCfg['sort_order'] ?? 'asc',
            ],
        ]);
    }

    /** @param array<string, string> $params */
    public function postConfig(array $params): never
    {
        $id = $params['id'];
        $datasetCfg = $this->requireDataset($id);
        $pagination = $this->resolvePagination($datasetCfg);

        if (!isset($datasetCfg['file'])) {
            $this->jsonError('Dataset has no data', 422);
        }

        [$columnConfig] = $this->buildColumnConfig($datasetCfg);

        $this->json(['data' => $this->resolveParams($this->parseJsonBody(), $columnConfig, $datasetCfg, $pagination)]);
    }

    /** @param array<string, string> $params */
    public function getData(array $params): never
    {
        $id = $params['id'];
        $datasetCfg = $this->requireDataset($id);
        $pagination = $this->resolvePagination($datasetCfg);

        if (!isset($datasetCfg['file'])) {
            $this->json([
                'data' => [
                    'items'       => [],
                    'total'       => 0,
                    'page'        => 1,
                    'per_page'    => $pagination['default_per_page'],
                    'total_pages' => 0,
                    'from'        => 0,
                    'to'          => 0,
                ],
            ]);
        }

        $items                          = $this->loadItems($datasetCfg);
        [$columnConfig, $searchColumns] = $this->buildColumnConfig($datasetCfg, $items);

        $resolved = $this->resolveParams($_GET, $columnConfig, $datasetCfg, $pagination);
        $perPage  = $resolved['per_page'];
        $sort     = $resolved['sort'];
        $dir      = $resolved['dir'];
        $page     = $resolved['page'];
        $q        = $resolved['q'];
        $order    = SortOrder::from($dir);

        $paginator = new Paginator(
            items: $items,
            perPage: $perPage,
            sort: new PaginatorSort(sort_order: $order, columns: $columnConfig),
            search: new PaginatorSearch(columns: $searchColumns),
        );

        if ($q !== '') {
            $paginator = $paginator->searchBy($q);
        }
        if ($sort !== null) {
            $paginator = $paginator->sortBy($sort);
        }

        $total      = $paginator->getTotalItems();
        $totalPages = $paginator->getTotalPages();
        $page       = min($page, max(1, $totalPages));
        $rows       = $totalPages > 0 ? $paginator->getPage($page) : [];

        $this->json([
            'data' => [
                'items'       => array_values($rows),
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => $totalPages,
                'from'        => $total > 0 ? ($page - 1) * $perPage + 1 : 0,
                'to'          => min($page * $perPage, $total),
            ],
        ]);
    }

    // helpers

    /**
     * @return array<string, mixed>
     */
    private function requireDataset(string $id): array
    {
        /** @var array<string, array<string, mixed>> $datasets */
        $datasets = $this->config->get('datasets', []);

        if (!array_key_exists($id, $datasets)) {
            $this->jsonError('Dataset not found', 404);
        }

        return $datasets[$id];
    }

    /**
     * @param array<string, mixed> $datasetCfg
     * @return array{per_page_options: list<int>, default_per_page: int}
     */
    private function resolvePagination(array $datasetCfg): array
    {
        /** @var array{per_page_options: list<int>, default_per_page: int} */
        return array_merge(
            [
                'default_per_page' => $this->config->get('pagination.default_per_page', 10),
                'per_page_options' => $this->config->get('pagination.per_page_options', [10, 20, 50]),
            ],
            $datasetCfg['pagination'] ?? []
        );
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $columnConfig
     * @param array<string, mixed> $datasetCfg
     * @param array{per_page_options: list<int>, default_per_page: int} $pagination
     * @return array{per_page: int, sort: string|null, dir: string, page: int, q: string}
     */
    private function resolveParams(array $input, array $columnConfig, array $datasetCfg, array $pagination): array
    {
        $allowedPerPage = $pagination['per_page_options'];
        $defaultPerPage = $pagination['default_per_page'];

        $perPage = in_array((int) ($input['per_page'] ?? $defaultPerPage), $allowedPerPage, true)
            ? (int) ($input['per_page'] ?? $defaultPerPage)
            : $defaultPerPage;

        $sort = isset($input['sort']) && is_string($input['sort']) && array_key_exists($input['sort'], $columnConfig)
            ? $input['sort']
            : null;

        if (isset($input['dir']) && in_array($input['dir'], SortOrder::values(), true)) {
            $dir = $input['dir'];
        } else {
            $dir = $datasetCfg['sort_order'] ?? 'asc';
        }

        return [
            'per_page' => $perPage,
            'sort'     => $sort,
            'dir'      => $dir,
            'page'     => max(1, (int) ($input['page'] ?? 1)),
            'q'        => trim((string) ($input['q'] ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $datasetCfg
     * @param list<array<string, mixed>>|null $items
     * @return array{0: array<string, array{label: string, sort_enabled: bool, sort_order?: string}>, 1: list<string>, 2: list<array<string, mixed>>}
     */
    private function buildColumnConfig(array $datasetCfg, ?array $items = null): array
    {
        if ($items === null && !isset($datasetCfg['columns'])) {
            $items = $this->loadItems($datasetCfg);
        }

        $columnConfig = [];
        if (isset($datasetCfg['columns'])) {
            /** @var array<string, array{label: string, sort_enabled: bool, sort_order?: string}> $cols */
            $cols = $datasetCfg['columns'];
            foreach ($cols as $key => $col) {
                $entry = ['label' => $col['label'], 'sort_enabled' => (bool) $col['sort_enabled']];
                if (isset($col['sort_order'])) {
                    $entry['sort_order'] = $col['sort_order'];
                }
                $columnConfig[$key] = $entry;
            }
        } else {
            foreach (array_keys((array) ($items[0] ?? [])) as $key) {
                $columnConfig[(string) $key] = [
                    'label'        => ucfirst(str_replace('_', ' ', (string) $key)),
                    'sort_enabled' => true,
                ];
            }
        }

        /** @var list<string> $searchColumns */
        $searchColumns = $datasetCfg['search_columns'] ?? array_keys($columnConfig);

        return [$columnConfig, $searchColumns, $items ?? []];
    }

    /**
     * @param array<string, mixed> $datasetCfg
     * @return list<array<string, mixed>>
     */
    private function loadItems(array $datasetCfg): array
    {
        $base     = (string) realpath(__DIR__ . '/../../data');
        $resolved = realpath(__DIR__ . '/../../' . (string) ($datasetCfg['file'] ?? ''));

        if ($resolved === false || !str_starts_with($resolved, $base . '/')) {
            $this->jsonError('Invalid dataset file path', 400);
        }

        return require $resolved;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, int $status = 200): never
    {
        throw new JsonResponse($data, $status);
    }

    private function jsonError(string $message, int $status): never
    {
        throw new JsonResponse(['error' => $message], $status);
    }

    /** @return array<string, mixed> */
    private function parseJsonBody(): array
    {
        $raw = (string) file_get_contents('php://input');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
