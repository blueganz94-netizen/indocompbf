<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

const VALID_TIERS = [
    'HT1',
    'LT1',
    'HT2',
    'LT2',
    'HT3',
    'LT3',
    'HT4',
    'LT4',
    'HT5',
    'LT5',
];

const VALID_FRUITS = [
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

$jsonPath = $argv[1] ?? null;

if ($jsonPath === null) {
    fwrite(
        STDERR,
        "Usage: php import_players.php <path-to-players.json>\n"
    );
    exit(1);
}

if (!is_file($jsonPath)) {
    fwrite(
        STDERR,
        "ERROR: JSON file not found: {$jsonPath}\n"
    );
    exit(1);
}

$json = file_get_contents($jsonPath);

if ($json === false) {
    fwrite(
        STDERR,
        "ERROR: Failed to read JSON file.\n"
    );
    exit(1);
}

$data = json_decode($json, true);

if (!is_array($data)) {
    fwrite(
        STDERR,
        "ERROR: JSON must contain an array.\n"
    );
    exit(1);
}

echo "Found " . count($data) . " players in JSON.\n";

$errors = [];
$players = [];

foreach ($data as $index => $player) {
    $row = $index + 1;

    if (!is_array($player)) {
        $errors[] = "Row {$row}: player must be an object.";
        continue;
    }

    $legacyId = isset($player['id'])
        ? trim((string) $player['id'])
        : '';

    $name = isset($player['name'])
        ? trim((string) $player['name'])
        : '';

    $tier = isset($player['tier'])
        ? trim((string) $player['tier'])
        : '';

    $country = isset($player['country'])
        ? trim((string) $player['country'])
        : 'Indonesia';

    $image = isset($player['image'])
        ? trim((string) $player['image'])
        : '';

    $fruit = isset($player['fruit'])
        ? trim((string) $player['fruit'])
        : '';

    $discord = isset($player['discord'])
        ? trim((string) $player['discord'])
        : '';

    $youtube = isset($player['youtube'])
        ? trim((string) $player['youtube'])
        : '';

    $tiktok = isset($player['tiktok'])
        ? trim((string) $player['tiktok'])
        : '';

    if ($legacyId === '') {
        $errors[] = "Row {$row}: missing id.";
        continue;
    }

    if ($name === '') {
        $errors[] = "Row {$row}: missing name.";
        continue;
    }

    if (!in_array($tier, VALID_TIERS, true)) {
        $errors[] = "Row {$row} ({$name}): invalid tier '{$tier}'.";
        continue;
    }

    if ($fruit !== '' && !in_array($fruit, VALID_FRUITS, true)) {
        $errors[] = "Row {$row} ({$name}): invalid fruit '{$fruit}'.";
        continue;
    }

    $players[] = [
        'legacy_id' => $legacyId,
        'name' => $name,
        'tier' => $tier,
        'country' => $country !== '' ? $country : 'Indonesia',
        'image' => $image !== '' ? $image : null,
        'fruit' => $fruit !== '' ? $fruit : null,
        'discord' => $discord !== '' ? $discord : null,
        'youtube' => $youtube !== '' ? $youtube : null,
        'tiktok' => $tiktok !== '' ? $tiktok : null,
    ];
}

if ($errors !== []) {
    echo "\nValidation failed.\n\n";

    foreach ($errors as $error) {
        echo "- {$error}\n";
    }

    echo "\nNo database changes were made.\n";

    exit(1);
}

echo "Validation passed: " . count($players) . " players.\n";

try {
    $db = getDatabase();

    $db->beginTransaction();

    $sql = <<<'SQL'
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
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    tier = VALUES(tier),
    country = VALUES(country),
    image = VALUES(image),
    fruit = VALUES(fruit),
    discord = VALUES(discord),
    youtube = VALUES(youtube),
    tiktok = VALUES(tiktok)
SQL;

    $stmt = $db->prepare($sql);

    foreach ($players as $player) {
        $stmt->execute($player);
    }

    $db->commit();

    $count = (int) $db
        ->query('SELECT COUNT(*) FROM players')
        ->fetchColumn();

    echo "\nMigration completed successfully.\n";
    echo "JSON records : " . count($players) . "\n";
    echo "SQL records  : {$count}\n";

    if ($count !== count($players)) {
        echo "\nWARNING: JSON/SQL count mismatch.\n";
        exit(1);
    }

    $missing = [];

    $checkStmt = $db->prepare(
        'SELECT COUNT(*) FROM players WHERE legacy_id = :legacy_id'
    );

    foreach ($players as $player) {
        $checkStmt->execute([
            'legacy_id' => $player['legacy_id'],
        ]);

        if ((int) $checkStmt->fetchColumn() !== 1) {
            $missing[] = $player['legacy_id'];
        }
    }

    if ($missing !== []) {
        echo "\nMissing legacy IDs:\n";

        foreach ($missing as $legacyId) {
            echo "- {$legacyId}\n";
        }

        exit(1);
    }

    echo "Legacy ID verification: PASSED\n";
    echo "All " . count($players) . " JSON records exist in SQL.\n";

} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    fwrite(
        STDERR,
        "\nMigration failed: {$e->getMessage()}\n"
    );

    exit(1);
}