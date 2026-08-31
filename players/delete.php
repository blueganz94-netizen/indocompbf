<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/cors.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/player_order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed.', 405);
}

$admin = requireAdmin();

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    json_error('Invalid player ID.');
}

try {
    $db = getDatabase();

    $stmt = $db->prepare('
        SELECT
            id,
            legacy_id,
            name,
            tier,
            country,
            image,
            fruit,
            discord,
            youtube,
            tiktok
        FROM players
        WHERE id = :id
        LIMIT 1
    ');

    $stmt->execute([
        'id' => $id,
    ]);

    $player = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$player) {
        json_error('Player not found.', 404);
    }

    $db->beginTransaction();

    $stmt = $db->prepare('
        DELETE FROM players
        WHERE legacy_id = :legacy_id
    ');

    $stmt->execute([
        'legacy_id' => (string) $player['legacy_id'],
    ]);

    $stmt = $db->query('
        SELECT
            legacy_id
        FROM players
        ORDER BY id ASC
    ');

    $remainingPlayers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $orderedLegacyIds = [];

    foreach ($remainingPlayers as $remainingPlayer) {
        $orderedLegacyIds[] = (string) $remainingPlayer['legacy_id'];
    }

    reorderPlayers(
        $db,
        $orderedLegacyIds
    );

    $stmt = $db->prepare('
        INSERT INTO audit_logs (
            admin_id,
            action,
            target_type,
            target_id,
            old_data,
            new_data
        )
        VALUES (
            :admin_id,
            :action,
            :target_type,
            :target_id,
            :old_data,
            :new_data
        )
    ');

    $stmt->execute([
        'admin_id' => $admin['id'],
        'action' => 'delete',
        'target_type' => 'player',
        'target_id' => (int) $player['id'],
        'old_data' => json_encode(
            $player,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
        'new_data' => null,
    ]);

    $db->commit();

    json_success([
        'deleted' => true,
        'player' => $player,
    ]);

} catch (Throwable $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log(
        'Failed to delete player: ' . $e->getMessage()
    );

    json_error(
        'Failed to delete player.',
        500
    );
}