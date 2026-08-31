<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/cors.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = getDatabase();

    $search = trim($_GET['search'] ?? '');
    $tier = trim($_GET['tier'] ?? '');
    $fruit = trim($_GET['fruit'] ?? '');

    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = 'name LIKE :search';
        $params['search'] = '%' . $search . '%';
    }

    if ($tier !== '') {
        $conditions[] = 'tier = :tier';
        $params['tier'] = $tier;
    }

    if ($fruit !== '') {
        $conditions[] = 'fruit = :fruit';
        $params['fruit'] = $fruit;
    }

    $sql = '
        SELECT
            id,
            name,
            tier,
            country,
            image,
            fruit,
            discord,
            youtube,
            tiktok
        FROM players
    ';

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= '
       ORDER BY id ASC
    ';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    $players = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $players
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('Failed to fetch players: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch players.'
    ]);
}