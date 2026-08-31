<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

try {
    $db = getDatabase();

    $result = $db->query('SELECT DATABASE() AS database_name')->fetch();

    echo 'Database connection successful!' . PHP_EOL;
    echo 'Database: ' . $result['database_name'] . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);

    echo 'Database connection failed.' . PHP_EOL;
    echo $e->getMessage() . PHP_EOL;
}