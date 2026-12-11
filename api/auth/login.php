<?php
/**
 * API Auth Login - POST /api/auth/login.php
 * Login pengguna dengan email dan password
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    // Start session early for CSRF validation
    session_start_secure();

    require_csrf_or_die();
    $pdo = db();

    $input = mv_input();

    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');

    if (!$email || !$password) {
        mv_fail('Email dan password wajib diisi', 400);
    }
    if (mb_strlen($email) > 190 || strlen($password) > 128) {
        mv_fail('Email atau password melebihi batas panjang', 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mv_fail('Format email tidak valid', 400);
    }

    // Batasi per IP dan per (email+IP). Tidak memakai lockout per email saja,
    // supaya pihak lain tidak bisa mengunci akun korban dari IP berbeda.
    $ipKey = 'login_ip:' . mv_client_ip();
    $pairKey = 'login_pair:' . hash('sha256', $email . '|' . mv_client_ip());
    // Batas longgar per email (semua IP, 1 jam): hanya menunda brute force terdistribusi.
    $emailKey = 'login_email:' . hash('sha256', $email);
    // Catat percobaan SEBELUM verifikasi agar percobaan bersamaan tetap terhitung.
    $ipAttemptId = mv_rate_limit_begin($pdo, $ipKey);
    $pairAttemptId = mv_rate_limit_begin($pdo, $pairKey);
    $emailAttemptId = mv_rate_limit_begin($pdo, $emailKey);
    $wait = max(
        mv_rate_limit_remaining($pdo, $ipKey, 21),
        mv_rate_limit_remaining($pdo, $pairKey, 6),
        mv_rate_limit_remaining($pdo, $emailKey, 31, 3600)
    );
    if ($wait > 0) {
        // Jangan simpan baris percobaan yang langsung ditolak agar tabel tidak membengkak.
        mv_rate_limit_discard($pdo, $emailAttemptId);
        mv_rate_limit_discard($pdo, $ipAttemptId);
        mv_rate_limit_discard($pdo, $pairAttemptId);
        $mins = max(1, (int) ceil($wait / 60));
        mv_fail("Terlalu banyak percobaan login. Coba lagi dalam {$mins} menit.", 429);
    }

    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_active FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Dummy hash untuk menyamakan waktu respons ketika email tidak terdaftar
    $hashToCheck = $user ? $user['password_hash'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $passwordValid = password_verify($password, $hashToCheck);

    if (!$user || !$passwordValid) {
        // Baris percobaan dibiarkan tersimpan sebagai penalti.
        mv_fail('Email atau password salah', 401);
    }

    if (!$user['is_active']) {
        mv_fail('Akun tidak aktif', 403);
    }

    // Login berhasil: hapus baris percobaan ini dan reset penalti pasangan email+IP.
    mv_rate_limit_discard($pdo, $emailAttemptId);
    mv_rate_limit_discard($pdo, $ipAttemptId);
    mv_rate_limit_discard($pdo, $pairAttemptId);
    mv_rate_limit_clear($pdo, $pairKey);

    // Regenerate session ID dan rotasi CSRF token saat login
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['password_fingerprint'] = hash('sha256', (string) $user['password_hash']);

    $newCsrf = rotate_csrf_token();

    echo json_encode([
        'success' => true,
        'message' => 'Login berhasil',
        'data' => [
            'id' => $user['id'],
            'username' => $user['name'],
            'email' => $user['email'],
            'full_name' => $user['full_name'] ?? $user['name'],
            'role' => $user['role'],
            'csrf_token' => $newCsrf
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Login');
}