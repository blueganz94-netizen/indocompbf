<?php

declare(strict_types=1);

function getPlayerTiers(): array
{
    return [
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
}

function getTierIndex(string $tier): int
{
    $tiers = getPlayerTiers();

    $index = array_search($tier, $tiers, true);

    if ($index === false) {
        throw new InvalidArgumentException(
            'Invalid tier: ' . $tier
        );
    }

    return $index;
}

function reorderPlayers(PDO $db, array $orderedLegacyIds): void
{
    $stmt = $db->query('
        SELECT
            id,
            legacy_id
        FROM players
        ORDER BY id ASC
    ');

    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$players) {
        return;
    }

    $existingLegacyIds = [];

    foreach ($players as $player) {
        $legacyId = (string) ($player['legacy_id'] ?? '');

        if ($legacyId === '') {
            throw new RuntimeException(
                'Player ID ' . $player['id'] . ' has no legacy_id.'
            );
        }

        $existingLegacyIds[] = $legacyId;
    }

    if (
        count($orderedLegacyIds) !== count($existingLegacyIds)
        || count(array_unique($orderedLegacyIds)) !== count($orderedLegacyIds)
        || array_diff($existingLegacyIds, $orderedLegacyIds)
        || array_diff($orderedLegacyIds, $existingLegacyIds)
    ) {
        throw new RuntimeException(
            'Invalid player ordering.'
        );
    }

    $offset = 1000000;

    $stmt = $db->prepare('
        UPDATE players
        SET id = id + :offset
    ');

    $stmt->execute([
        'offset' => $offset,
    ]);

    $stmt = $db->prepare('
        UPDATE players
        SET id = :new_id
        WHERE legacy_id = :legacy_id
    ');

    $newId = 1;

    foreach ($orderedLegacyIds as $legacyId) {
        $stmt->execute([
            'new_id' => $newId,
            'legacy_id' => $legacyId,
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Failed to assign ID ' . $newId .
                ' to player legacy_id ' . $legacyId
            );
        }

        $newId++;
    }
}