<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/response.php';

function startAuthSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    session_start();
}

function requireAdmin(): array
{
    startAuthSession();

    if (empty($_SESSION['admin_id'])) {
        json_error('Authentication required.', 401);
    }

    $db = getDatabase();

    $stmt = $db->prepare('
        SELECT
            id,
            username
        FROM admins
        WHERE id = :id
        LIMIT 1
    ');

    $stmt->execute([
        'id' => $_SESSION['admin_id'],
    ]);

    $admin = $stmt->fetch();

    if (!$admin) {
        session_destroy();
        json_error('Invalid session.', 401);
    }

    return $admin;
}