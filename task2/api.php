<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Api\DatasetController;
use App\Api\JsonResponse;
use App\Config;
use App\Router;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$config     = new Config(__DIR__ . '/config.yaml');
$controller = new DatasetController($config);

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

// strip the /api prefix so routes match as /datasets/...
$path = (string) preg_replace('#^/api#', '', $uri);
if ($path === '') {
    $path = '/';
}

$router = new Router();
$router->get('/datasets', fn() => $controller->listDatasets());
$router->get('/datasets/{id}/config', fn(array $p) => $controller->getConfig($p));
$router->post('/datasets/{id}/config', fn(array $p) => $controller->postConfig($p));
$router->get('/datasets/{id}/data', fn(array $p) => $controller->getData($p));

try {
    $router->dispatch($method, $path);
} catch (JsonResponse $response) {
    http_response_code($response->status);
    echo json_encode($response->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
