<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/cors.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/player_order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$admin = requireAdmin();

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

    $db->beginTransaction();

    $stmt = $db->query('
        SELECT
            COALESCE(
                MAX(CAST(legacy_id AS UNSIGNED)),
                0
            ) + 1
        FROM players
    ');

    $legacyId = (string) $stmt->fetchColumn();

    $stmt = $db->prepare('
        INSERT INTO players (
            legacy_id,
            name,
            tier,
            country,
            image,
            fruit,
            discord,
            youtube,
            tiktok
        )
        VALUES (
            :legacy_id,
            :name,
            :tier,
            :country,
            :image,
            :fruit,
            :discord,
            :youtube,
            :tiktok
        )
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

    $stmt = $db->query('
        SELECT
            legacy_id,
            tier,
            id
        FROM players
        ORDER BY id ASC
    ');

    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $newTierIndex = getTierIndex($tier);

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

    foreach ($target as $player) {
        $orderedLegacyIds[] = (string) $player['legacy_id'];
    }

    $orderedLegacyIds[] = $legacyId;

    foreach ($after as $player) {
        $orderedLegacyIds[] = (string) $player['legacy_id'];
    }

    reorderPlayers(
        $db,
        $orderedLegacyIds
    );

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

    $player = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$player) {
        throw new RuntimeException(
            'Failed to locate created player.'
        );
    }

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
        'action' => 'create',
        'target_type' => 'player',
        'target_id' => (int) $player['id'],
        'old_data' => null,
        'new_data' => json_encode(
            $player,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
    ]);

    $db->commit();

    json_success($player, 201);

} catch (Throwable $e) {

    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log(
        'Failed to create player: ' . $e->getMessage()
    );

    json_error(
        'Failed to create player.',
        500
    );
}