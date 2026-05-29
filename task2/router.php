<?php

/**
 * PHP built-in server router — replicates nginx routing for local development.
 * Usage: php -S localhost:8081 router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Route /api/* to api.php
if (preg_match('#^/api(/|$)#', $uri)) {
    require __DIR__ . '/api.php';
    return true;
}

// Serve static files from public/
$file = __DIR__ . '/public' . $uri;
if ($uri !== '/' && file_exists($file) && is_file($file)) {
    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'html' => 'text/html; charset=utf-8',
        'json' => 'application/json',
        'png'  => 'image/png',
        'svg'  => 'image/svg+xml',
        default => 'application/octet-stream',
    };
    header("Content-Type: $mime");
    readfile($file);
    return true;
}

// Fallback — serve SPA index.html
header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__ . '/public/index.html');
return true;

