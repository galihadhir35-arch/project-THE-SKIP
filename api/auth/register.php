<?php
/**
 * API Auth Register - POST /api/auth/register.php
 * Registrasi pengguna baru (role buyer)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    require_csrf_or_die();
    $pdo = db();

    $input = mv_input();

    $name = trim((string) ($input['name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');
    $confirm = (string) ($input['confirm_password'] ?? '');

    if (!$name || !$email || !$password) {
        mv_fail('Nama, email, dan password wajib diisi', 400);
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        mv_fail('Nama harus 2–100 karakter', 400);
    }
    if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mv_fail('Format email tidak valid (maks 190 karakter)', 400);
    }

    $minLen = max(8, (int) ($config['security']['password_min_length'] ?? 8));
    if (strlen($password) < $minLen || strlen($password) > 128) {
        mv_fail("Password harus {$minLen}–128 karakter", 400);
    }

    if ($password !== $confirm) {
        mv_fail('Konfirmasi password tidak sama', 400);
    }

    $ipKey = 'register_ip:' . mv_client_ip();
    $wait = mv_rate_limit_remaining($pdo, $ipKey, 10);
    if ($wait > 0) {
        $mins = max(1, (int) ceil($wait / 60));
        mv_fail("Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$mins} menit.", 429);
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        mv_rate_limit_record($pdo, $ipKey);
        mv_fail('Pendaftaran tidak dapat diproses. Periksa email Anda atau masuk jika sudah memiliki akun.', 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $userId = 'u_' . bin2hex(random_bytes(16));
    $stmt = $pdo->prepare("
        INSERT INTO users (id, name, email, password_hash, role, is_active, created_at)
        VALUES (?, ?, ?, ?, 'buyer', 1, NOW())
    ");
    try {
        $stmt->execute([$userId, $name, $email, $hash]);
    } catch (PDOException $e) {
        // Balapan dua request dengan email sama: tangani pelanggaran UNIQUE.
        if (($e->errorInfo[1] ?? 0) === 1062 || $e->getCode() === '23000') {
            mv_fail('Pendaftaran tidak dapat diproses. Periksa email Anda atau masuk jika sudah memiliki akun.', 409);
        }
        throw $e;
    }

    // Auto login after registration
    session_start_secure();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $name;
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $name;
    $_SESSION['role'] = 'buyer';
    $_SESSION['last_activity'] = time();
    $_SESSION['password_fingerprint'] = hash('sha256', $hash);

    $newCsrf = rotate_csrf_token();

    echo json_encode([
        'success' => true,
        'message' => 'Registrasi berhasil. Selamat datang di MerchVerse!',
        'data' => [
            'id' => $userId,
            'username' => $name,
            'email' => $email,
            'full_name' => $name,
            'role' => 'buyer',
            'csrf_token' => $newCsrf
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Register');
}