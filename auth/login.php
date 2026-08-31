<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/cors.php';
require_once __DIR__ . '/../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

startAuthSession();

$input = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($input)) {
    json_error('Invalid JSON body.');
}

$username = trim((string) ($input['username'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    json_error('Username and password are required.');
}

try {
    $db = getDatabase();

    $stmt = $db->prepare('
        SELECT
            id,
            username,
            password_hash
        FROM admins
        WHERE username = :username
        LIMIT 1
    ');

    $stmt->execute([
        'username' => $username,
    ]);

    $admin = $stmt->fetch();

    if (
        !$admin ||
        !password_verify($password, $admin['password_hash'])
    ) {
        json_error('Invalid username or password.', 401);
    }

    session_regenerate_id(true);

    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];

    json_success([
        'id' => (int) $admin['id'],
        'username' => $admin['username'],
    ]);

} catch (Throwable $e) {
    error_log('Admin login failed: ' . $e->getMessage());

    json_error(
        'Login failed.',
        500
    );
}