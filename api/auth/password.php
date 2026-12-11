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

    $current = (string) ($input['current_password'] ?? '');
    $newPass = (string) ($input['new_password'] ?? '');
    $confirm = (string) ($input['confirm_password'] ?? '');

    if (!$current || !$newPass || !$confirm) {
        mv_fail('Semua field wajib diisi', 400);
    }

    $config = require __DIR__ . '/../../config.php';
    $minLen = max(8, (int) ($config['security']['password_min_length'] ?? 8));
    if (strlen($newPass) < $minLen || strlen($newPass) > 128) {
        mv_fail("Password baru harus {$minLen}–128 karakter", 400);
    }

    if ($newPass !== $confirm) {
        mv_fail('Konfirmasi password tidak sama', 400);
    }

    $pwdKey = 'pwd_verify:' . $userId;
    // Catat percobaan sebelum verifikasi agar percobaan bersamaan tidak lolos.
    $attemptId = mv_rate_limit_begin($pdo, $pwdKey);
    $wait = mv_rate_limit_remaining($pdo, $pwdKey, 6);
    if ($wait > 0) {
        mv_rate_limit_discard($pdo, $attemptId);
        $mins = max(1, (int) ceil($wait / 60));
        mv_fail("Terlalu banyak percobaan password salah. Coba lagi dalam {$mins} menit.", 429);
    }

    // Verify current password
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password_hash'])) {
        mv_fail('Password saat ini salah', 401);
    }

    mv_rate_limit_discard($pdo, $attemptId);
    mv_rate_limit_clear($pdo, $pwdKey);
    $newHash = password_hash($newPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newHash, $userId]);

    session_regenerate_id(true);
    // Sesi ini tetap valid; sesi lain untuk akun yang sama akan dianggap tidak berlaku.
    $_SESSION['password_fingerprint'] = hash('sha256', $newHash);
    $newCsrf = rotate_csrf_token();

    echo json_encode([
        'success' => true,
        'message' => 'Password berhasil diubah',
        'data' => ['csrf_token' => $newCsrf]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Change Password');
}