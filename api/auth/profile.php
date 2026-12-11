<?php
/**
 * API Auth Profile Update - PUT /api/auth/profile.php
 * Memperbarui profil pengguna (nama, email)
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

    $name = trim((string) ($input['name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $currentPassword = (string) ($input['current_password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        mv_fail('Nama harus 2–100 karakter', 400);
    }

    if (!$email || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mv_fail('Format email tidak valid (maks 190 karakter)', 400);
    }

    $stmt = $pdo->prepare("SELECT email, password_hash, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $currentUser = $stmt->fetch();
    if (!$currentUser) {
        mv_fail('Pengguna tidak ditemukan', 404);
    }

    if ($email !== $currentUser['email']) {
        $pwdKey = 'pwd_verify:' . $userId;
        $wait = mv_rate_limit_remaining($pdo, $pwdKey);
        if ($wait > 0) {
            $mins = max(1, (int) ceil($wait / 60));
            mv_fail("Terlalu banyak percobaan verifikasi password. Coba lagi dalam {$mins} menit.", 429);
        }
        if ($currentPassword === '' || !password_verify($currentPassword, $currentUser['password_hash'])) {
            mv_rate_limit_record($pdo, $pwdKey);
            mv_fail('Password saat ini wajib diisi dengan benar untuk mengganti email', 401);
        }
        mv_rate_limit_clear($pdo, $pwdKey);

        // Check if email already exists for another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            mv_fail('Email sudah digunakan pengguna lain', 409);
        }
    }

    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$name, $email, $userId]);

    // Update session
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['full_name'] = $name;
    $_SESSION['email'] = $email;

    echo json_encode([
        'success' => true,
        'message' => 'Profil berhasil diperbarui',
        'data' => [
            'id' => $userId,
            'username' => $name,
            'email' => $email,
            'full_name' => $name,
            'role' => $currentUser['role']
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Profile Update');
}