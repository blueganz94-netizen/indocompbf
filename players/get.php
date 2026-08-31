<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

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
        ORDER BY
            FIELD(
                tier,
                "HT1", "LT1",
                "HT2", "LT2",
                "HT3", "LT3",
                "HT4", "LT4",
                "HT5", "LT5"
            ),
            name ASC
    ';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    json_success($stmt->fetchAll());

} catch (Throwable $e) {
    error_log('Failed to fetch players: ' . $e->getMessage());

    json_error(
        'Failed to fetch players.',
        500
    );
}