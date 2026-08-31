<?php

declare(strict_types=1);

function json_success(mixed $data = null, int $status = 200): never
{
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => true,
        'data' => $data,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    exit;
}

function json_error(
    string $message,
    int $status = 400,
    mixed $data = null
): never {
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    $response = [
        'success' => false,
        'message' => $message,
    ];

    if ($data !== null) {
        $response['data'] = $data;
    }

    echo json_encode(
        $response,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );

    exit;
}