<?php
/**
 * API Auth Change Password - PUT /api/auth/password.php
 * Mengubah password pengguna
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('PUT');
    require_login();
    require_csrf_or_die();

    $pdo = db();
    $userId = (string)$_SESSION['user_id'];

    $input = mv_input();

    $current = $input['current_password'] ?? '';
    $newPass = $input['new_password'] ?? '';
    $confirm = $input['confirm_password'] ?? '';

    if (!$current || !$newPass || !$confirm) {
        mv_fail('Semua field wajib diisi', 400);
    }

    if (strlen($newPass) < 8) {
        mv_fail('Password baru minimal 8 karakter', 400);
    }

    if ($newPass !== $confirm) {
        mv_fail('Konfirmasi password tidak sama', 400);
    }

    // Verify current password
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password_hash'])) {
        mv_fail('Password saat ini salah', 401);
    }

    $newHash = password_hash($newPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$newHash, $userId]);

    echo json_encode([
        'success' => true,
        'message' => 'Password berhasil diubah'
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Change Password');
}