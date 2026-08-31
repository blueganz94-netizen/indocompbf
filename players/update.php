<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/cors.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/player_order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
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

$input = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($input)) {
    json_error('Invalid JSON body.', 400);
}

$name = trim((string) ($input['name'] ?? ''));
$tier = trim((string) ($input['tier'] ?? ''));
$country = trim((string) ($input['country'] ?? 'Indonesia'));
$image = trim((string) ($input['image'] ?? ''));
$fruit = trim((string) ($input['fruit'] ?? ''));
$discord = trim((string) ($input['discord'] ?? ''));
$youtube = trim((string) ($input['youtube'] ?? ''));
$tiktok = trim((string) ($input['tiktok'] ?? ''));

$tiers = getPlayerTiers();

$fruits = [
    'Kitsune',
    'Portal',
    'Dough',
    'Control',
    'Sound',
    'Gas',
    'Ghost',
    'Diamond',
    'Flame',
];

if ($name === '') {
    json_error('Player name is required.');
}

if (!in_array($tier, $tiers, true)) {
    json_error('Invalid tier.');
}

if ($country === '') {
    json_error('Country is required.');
}

if ($fruit !== '' && !in_array($fruit, $fruits, true)) {
    json_error('Invalid fruit.');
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

    $oldPlayer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$oldPlayer) {
        json_error('Player not found.', 404);
    }

    $legacyId = (string) $oldPlayer['legacy_id'];
    $oldTier = (string) $oldPlayer['tier'];

    $oldTierIndex = getTierIndex($oldTier);
    $newTierIndex = getTierIndex($tier);

    $tierChanged = $oldTier !== $tier;

    $movement = 'same';

    if ($tierChanged) {
        if ($newTierIndex < $oldTierIndex) {
            $movement = 'promotion';
        } else {
            $movement = 'demotion';
        }
    }

    $db->beginTransaction();

    $stmt = $db->prepare('
        UPDATE players
        SET
            name = :name,
            tier = :tier,
            country = :country,
            image = :image,
            fruit = :fruit,
            discord = :discord,
            youtube = :youtube,
            tiktok = :tiktok
        WHERE legacy_id = :legacy_id
    ');

    $stmt->execute([
        'legacy_id' => $legacyId,
        'name' => $name,
        'tier' => $tier,
        'country' => $country,
        'image' => $image !== '' ? $image : null,
        'fruit' => $fruit !== '' ? $fruit : null,
        'discord' => $discord !== '' ? $discord : null,
        'youtube' => $youtube !== '' ? $youtube : null,
        'tiktok' => $tiktok !== '' ? $tiktok : null,
    ]);

    if ($tierChanged) {

        $stmt = $db->query('
            SELECT
                legacy_id,
                id,
                tier
            FROM players
            ORDER BY id ASC
        ');

        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $before = [];
        $target = [];
        $after = [];

        foreach ($players as $player) {

            $playerLegacyId = (string) $player['legacy_id'];

            if ($playerLegacyId === $legacyId) {
                continue;
            }

            $playerTierIndex = getTierIndex(
                (string) $player['tier']
            );

            if ($playerTierIndex < $newTierIndex) {

                $before[] = $player;

            } elseif ($playerTierIndex === $newTierIndex) {

                $target[] = $player;

            } else {

                $after[] = $player;
            }
        }

        $orderedLegacyIds = [];

        foreach ($before as $player) {
            $orderedLegacyIds[] = (string) $player['legacy_id'];
        }

        if ($movement === 'promotion') {

            foreach ($target as $player) {
                $orderedLegacyIds[] = (string) $player['legacy_id'];
            }

            $orderedLegacyIds[] = $legacyId;

        } else {

            $orderedLegacyIds[] = $legacyId;

            foreach ($target as $player) {
                $orderedLegacyIds[] = (string) $player['legacy_id'];
            }
        }

        foreach ($after as $player) {
            $orderedLegacyIds[] = (string) $player['legacy_id'];
        }

        reorderPlayers(
            $db,
            $orderedLegacyIds
        );
    }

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
        WHERE legacy_id = :legacy_id
        LIMIT 1
    ');

    $stmt->execute([
        'legacy_id' => $legacyId,
    ]);

    $newPlayer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$newPlayer) {
        throw new RuntimeException(
            'Failed to locate player after update.'
        );
    }

    $auditOldData = $oldPlayer;

    $auditNewData = $newPlayer;

    $auditOldData['previous_id'] = (int) $id;
    $auditNewData['new_id'] = (int) $newPlayer['id'];
    $auditNewData['movement'] = $movement;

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
        'action' => 'update',
        'target_type' => 'player',
        'target_id' => (int) $newPlayer['id'],
        'old_data' => json_encode(
            $auditOldData,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
        'new_data' => json_encode(
            $auditNewData,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
    ]);

    $db->commit();

    json_success($newPlayer);

} catch (Throwable $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log(
        'Failed to update player: ' .
        $e->getMessage() .
        ' | File: ' .
        $e->getFile() .
        ' | Line: ' .
        $e->getLine()
    );

    json_error(
        'Failed to update player: ' . $e->getMessage(),
        500
    );
}