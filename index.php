<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers/response.php';

/*
|--------------------------------------------------------------------------
| CORS
|--------------------------------------------------------------------------
*/

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '') {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/*
|--------------------------------------------------------------------------
| Request
|--------------------------------------------------------------------------
*/

$requestUri = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$requestPath = trim($requestUri, '/');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/*
|--------------------------------------------------------------------------
| Remove "api/" prefix
|--------------------------------------------------------------------------
*/

if (str_starts_with($requestPath, 'api/')) {
    $requestPath = substr($requestPath, 4);
}

/*
|--------------------------------------------------------------------------
| GET /api/players
|--------------------------------------------------------------------------
*/

if (
    $method === 'GET' &&
    $requestPath === 'players'
) {
    require __DIR__ . '/players/list.php';
    exit;
}

/*
|--------------------------------------------------------------------------
| GET /api/players/{id}
|--------------------------------------------------------------------------
*/

if (
    $method === 'GET' &&
    preg_match(
        '#^players/([0-9]+)$#',
        $requestPath,
        $matches
    )
) {
    $_GET['id'] = $matches[1];

    require __DIR__ . '/players/get.php';
    exit;
}

/*
|--------------------------------------------------------------------------
| Route not found
|--------------------------------------------------------------------------
*/

json_error(
    'Route not found.',
    404
);