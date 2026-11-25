<?php
/**
 * API Auth Me - GET /api/auth/me.php
 * Mendapatkan data pengguna yang sedang login
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    $user = auth_get_current_user();

    if (!$user) {
        mv_fail('Belum login', 401);
    }

    $pdo = db();

    // Get additional user info if needed
    $stmt = $pdo->prepare("SELECT id, name, email, role, is_active, created_at FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $userData = $stmt->fetch();

    // Alias yang dipakai front-end (login.php juga mengembalikan username/full_name)
    $userData['username'] = $userData['name'];
    $userData['full_name'] = $userData['name'];

    echo json_encode([
        'success' => true,
        'data' => $userData
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Me');
}